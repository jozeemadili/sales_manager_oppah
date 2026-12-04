import 'package:flutter/material.dart';

import '../api.dart';
import '../i18n.dart';
import '../main.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/common.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _form = GlobalKey<FormState>();
  final _login = TextEditingController();
  final _password = TextEditingController();
  bool _busy = false;
  bool _hide = true;
  String? _error;

  Future<void> _submit() async {
    FocusScope.of(context).unfocus();
    if (!_form.currentState!.validate()) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await Session.login(_login.text.trim(), _password.text);
      Go.createPin();
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: Form(
              key: _form,
              child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                Image.asset('assets/logo.png', height: 120),
                const SizedBox(height: 16),
                Text(tr('login_title'),
                    textAlign: TextAlign.center, style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w800, color: OppahTheme.ink)),
                const SizedBox(height: 6),
                Text(tr('login_hint'), textAlign: TextAlign.center, style: const TextStyle(fontSize: 15, color: OppahTheme.muted)),
                const SizedBox(height: 28),
                if (_error != null) ...[
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(color: const Color(0xFFFBEBEB), borderRadius: BorderRadius.circular(12)),
                    child: Row(children: [
                      const Icon(Icons.error_outline, color: OppahTheme.red),
                      const SizedBox(width: 10),
                      Expanded(child: Text(_error!, style: const TextStyle(color: OppahTheme.red, fontSize: 15))),
                    ]),
                  ),
                  const SizedBox(height: 16),
                ],
                TextFormField(
                  controller: _login,
                  keyboardType: TextInputType.emailAddress,
                  autofillHints: const [AutofillHints.telephoneNumber, AutofillHints.email],
                  textInputAction: TextInputAction.next,
                  style: const TextStyle(fontSize: 18),
                  decoration: InputDecoration(
                    labelText: tr('login_field'),
                    hintText: tr('login_field_example'),
                    prefixIcon: const Icon(Icons.person_outline),
                  ),
                  validator: (v) => (v == null || v.trim().length < 5) ? tr('need_login') : null,
                ),
                const SizedBox(height: 14),
                TextFormField(
                  controller: _password,
                  obscureText: _hide,
                  autofillHints: const [AutofillHints.password],
                  style: const TextStyle(fontSize: 18),
                  decoration: InputDecoration(
                    labelText: tr('password'),
                    prefixIcon: const Icon(Icons.lock_outline),
                    suffixIcon: IconButton(
                      icon: Icon(_hide ? Icons.visibility_outlined : Icons.visibility_off_outlined),
                      onPressed: () => setState(() => _hide = !_hide),
                    ),
                  ),
                  validator: (v) => (v == null || v.isEmpty) ? tr('need_password') : null,
                  onFieldSubmitted: (_) => _submit(),
                ),
                const SizedBox(height: 24),
                BigButton(tr('login_button'), busy: _busy, onPressed: _submit, icon: Icons.login),
                const SizedBox(height: 18),
                Text(tr('forgot_password'), textAlign: TextAlign.center, style: const TextStyle(color: OppahTheme.muted)),
                const SizedBox(height: 8),
                TextButton(
                  onPressed: () async => Lang.set(Lang.isSwahili ? 'en' : 'sw'),
                  child: Text(Lang.isSwahili ? 'English' : 'Kiswahili'),
                ),
              ]),
            ),
          ),
        ),
      ),
    );
  }
}
