import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'dart:math';

import 'package:http/http.dart' as http;

import 'config.dart';
import 'i18n.dart';

/// Error from the portal API. [network] is true when the phone could not
/// reach the server (offline / timeout), so the user can simply try again.
class ApiException implements Exception {
  final String message;
  final int? status;
  final bool network;

  ApiException(this.message, {this.status, this.network = false});

  bool get unauthorized => status == 401;

  @override
  String toString() => message;
}

/// Talks to api/app/v1. Sends the login token, and for admins the store
/// they are looking at (X-Store-Id); the server ignores it for cashiers.
class Api {
  String? token;
  int? storeId;

  Uri _uri(String path) => Uri.parse('${Config.baseUrl}${Config.apiPrefix}/$path');

  Map<String, String> get _headers => {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        if (token != null) 'Authorization': 'Bearer $token',
        if (storeId != null) 'X-Store-Id': '$storeId',
      };

  Future<Map<String, dynamic>> get(String path, [Map<String, dynamic>? query]) {
    var uri = _uri(path);
    final q = {for (final e in (query ?? {}).entries) if (e.value != null && '${e.value}'.isNotEmpty) e.key: '${e.value}'};
    if (q.isNotEmpty) uri = uri.replace(queryParameters: q);
    return _send(() => http.get(uri, headers: _headers));
  }

  /// Form post with files (bank slip photos). [files]: field name -> paths.
  Future<Map<String, dynamic>> upload(String path, Map<String, String> fields, Map<String, List<String>> files) {
    return _send(() async {
      final req = http.MultipartRequest('POST', _uri(path))
        ..headers.addAll(Map.of(_headers)..remove('Content-Type'))
        ..fields.addAll(fields);
      for (final entry in files.entries) {
        for (final file in entry.value) {
          req.files.add(await http.MultipartFile.fromPath('${entry.key}[]', file));
        }
      }
      return http.Response.fromStream(await req.send().timeout(const Duration(seconds: 90)));
    });
  }

  /// Id the app gives each new entry, so a retry after a dropped connection
  /// is recognised by the server and not saved twice.
  static String newUuid() {
    final r = Random.secure();
    return List.generate(16, (_) => r.nextInt(256).toRadixString(16).padLeft(2, '0')).join();
  }

  Future<Map<String, dynamic>> post(String path, [Map<String, dynamic>? body]) =>
      _send(() => http.post(_uri(path), headers: _headers, body: jsonEncode(body ?? {})));

  Future<Map<String, dynamic>> _send(Future<http.Response> Function() call) async {
    http.Response res;
    try {
      res = await call().timeout(const Duration(seconds: 30));
    } on SocketException {
      throw ApiException(tr('err_offline'), network: true);
    } on TimeoutException {
      throw ApiException(tr('err_slow'), network: true);
    } on http.ClientException {
      throw ApiException(tr('err_offline'), network: true);
    }

    Map<String, dynamic> body = {};
    try {
      final decoded = jsonDecode(res.body);
      if (decoded is Map<String, dynamic>) body = decoded;
    } catch (_) {}

    if (res.statusCode >= 200 && res.statusCode < 300) return body;

    throw ApiException(_message(body, res.statusCode), status: res.statusCode, network: res.statusCode >= 500);
  }

  /// The server writes messages as "English / Kiswahili": show the half in
  /// the user's language.
  String _message(Map<String, dynamic> body, int status) {
    String? text;
    final errors = body['errors'];
    if (errors is Map && errors.isNotEmpty) {
      final first = errors.values.first;
      if (first is List && first.isNotEmpty) text = first.first.toString();
    }
    text ??= (body['message'] is String && (body['message'] as String).isNotEmpty) ? body['message'] : null;

    if (status == 401) return tr('err_login_again');
    if (text == null) return status == 403 ? tr('err_not_allowed') : '${tr('err_server')} ($status)';
    return pickLanguage(text);
  }
}
