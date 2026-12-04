import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:http/http.dart' as http;
import 'package:flutter/foundation.dart';
import 'package:flutter/painting.dart' show Color;

import 'config.dart';
import 'i18n.dart';
import 'session.dart';

/// Push messages (Firebase). Gives the server this phone's token after login
/// so the owner's events reach the phone. When Firebase is not set up (no
/// google-services.json in the build) everything here quietly does nothing;
/// the Arifa list in the app still works.
class Push {
  static bool _ready = false;
  static String? _token;
  static StreamSubscription? _refresh;

  /// Unread count for the home bell; bumped when a message arrives.
  static final unread = ValueNotifier<int>(0);

  /// A message in the tray was tapped: the home screen opens Arifa (after
  /// the PIN, if the app was locked).
  static bool pendingOpen = false;

  /// The tapped message's data (type, deposit_id, ...): the home screen opens
  /// the matching screen (a deposit opens its slip), else Arifa.
  static Map<String, dynamic> pendingData = {};
  static VoidCallback? onOpen;

  /// Android channel for every message. High importance = it pops over the
  /// screen with sound, like WhatsApp. The server and AndroidManifest use the
  /// same id. (A channel's importance cannot change once made, so a new
  /// behaviour needs a new id.)
  static const channelId = 'oppah_alerts';
  static final _local = FlutterLocalNotificationsPlugin();
  static int _localId = 0;

  static Future<void> init() async {
    try {
      await Firebase.initializeApp();
      _ready = true;
    } catch (e) {
      debugPrint('Push off: $e');
      return;
    }

    await _setUpLocal();

    // While the app is open Android does not show Firebase messages itself:
    // show it as a normal pop-up notification.
    FirebaseMessaging.onMessage.listen((m) {
      unread.value = unread.value + 1;
      final n = m.notification;
      if (n != null && Platform.isAndroid) _showLocal(n.title ?? '', n.body ?? '', m.data, n.android?.imageUrl);
    });
    FirebaseMessaging.onMessageOpenedApp.listen((m) => _opened(m.data));
    try {
      // The app was started by tapping a message.
      final first = await FirebaseMessaging.instance.getInitialMessage();
      if (first != null) {
        pendingOpen = true;
        pendingData = Map<String, dynamic>.from(first.data);
      }
    } catch (_) {}
  }

  static Future<void> _setUpLocal() async {
    try {
      await _local.initialize(
        settings: const InitializationSettings(
          android: AndroidInitializationSettings('ic_stat_oppah'),
          // iOS asks for permission through Firebase (register()).
          iOS: DarwinInitializationSettings(
            requestAlertPermission: false,
            requestBadgePermission: false,
            requestSoundPermission: false,
          ),
        ),
        onDidReceiveNotificationResponse: (r) {
          Map<String, dynamic> data = {};
          try {
            data = Map<String, dynamic>.from(jsonDecode(r.payload ?? '{}'));
          } catch (_) {}
          _opened(data);
        },
      );
      await _local
          .resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>()
          ?.createNotificationChannel(AndroidNotificationChannel(
            channelId,
            tr('ntf_channel'),
            description: tr('ntf_channel_hint'),
            importance: Importance.high,
          ));
      // iOS shows the banner itself while the app is open.
      await FirebaseMessaging.instance.setForegroundNotificationPresentationOptions(alert: true, badge: true, sound: true);
    } catch (e) {
      debugPrint('Local notifications off: $e');
    }
  }

  static void _opened(Map<String, dynamic> data) {
    pendingOpen = true;
    pendingData = Map<String, dynamic>.from(data);
    onOpen?.call();
  }

  static Future<void> _showLocal(String title, String body, Map<String, dynamic> data, String? imageUrl) async {
    try {
      // A picture in the message (the bank slip): download it to show it.
      AndroidBitmap<Object>? picture;
      if (imageUrl != null && imageUrl.isNotEmpty) {
        try {
          final res = await http.get(Uri.parse(imageUrl)).timeout(const Duration(seconds: 8));
          if (res.statusCode == 200) picture = ByteArrayAndroidBitmap(res.bodyBytes);
        } catch (_) {}
      }
      await _local.show(
        id: _localId++,
        title: title,
        body: body,
        notificationDetails: NotificationDetails(
          android: AndroidNotificationDetails(
            channelId,
            tr('ntf_channel'),
            channelDescription: tr('ntf_channel_hint'),
            importance: Importance.high,
            priority: Priority.high,
            color: const Color(0xFF1E7A4C),
            largeIcon: picture,
            styleInformation: picture != null
                ? BigPictureStyleInformation(picture, summaryText: body, hideExpandedLargeIcon: true)
                : BigTextStyleInformation(body),
          ),
        ),
        payload: jsonEncode(data),
      );
    } catch (e) {
      debugPrint('Show notification failed: $e');
    }
  }

  /// After login and on every start with a saved login. Safe to call often.
  static Future<void> register() async {
    if (!_ready || Session.api.token == null) return;
    try {
      final fm = FirebaseMessaging.instance;
      await fm.requestPermission(alert: true, badge: true, sound: true);
      // The classic FCM registration token: what the server's HTTP v1 send
      // expects (the newer register()/onRegistered gives an installation id).
      // ignore: deprecated_member_use
      final token = await fm.getToken();
      if (token == null) return;
      _token = token;
      await _send(token);
      // ignore: deprecated_member_use
      _refresh ??= fm.onTokenRefresh.listen((t) {
        _token = t;
        _send(t);
      });
    } catch (e) {
      debugPrint('Push register failed: $e');
    }
  }

  /// The language changed: the server sends push texts in this language.
  static Future<void> languageChanged() async {
    if (_token != null) await _send(_token!);
  }

  static Future<void> _send(String token) async {
    if (Session.api.token == null) return;
    try {
      await Session.api.post('devices', {
        'fcm_token': token,
        'platform': Platform.isIOS ? 'ios' : 'android',
        'lang': Lang.code.value,
        'app_version': Config.version,
      });
    } catch (_) {
      // Next start tries again.
    }
  }

  /// Before logout (the server also drops it with the login token).
  static Future<void> unregister() async {
    final token = _token;
    if (!_ready || token == null || Session.api.token == null) return;
    try {
      await Session.api.post('devices/remove', {'fcm_token': token});
    } catch (_) {}
  }
}
