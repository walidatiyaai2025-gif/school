import 'package:flutter/material.dart';
import '../core/language_catalog.dart';
import '../core/strings.dart';
import '../data/app_store.dart';
import '../services/notifications_service.dart';

/// Language chooser used during onboarding and after sign-in.
class LanguageToggle extends StatelessWidget {
  const LanguageToggle({super.key, required this.store, this.onChanged, this.notifications});
  final AppStore store;
  final VoidCallback? onChanged;
  final NotificationService? notifications;

  Future<void> _choose(BuildContext context) async {
    final selected = await showModalBottomSheet<String>(
      context: context, isScrollControlled: true, showDragHandle: true,
      builder: (sheet) => SafeArea(
        child: SizedBox(height: MediaQuery.sizeOf(sheet).height * .72,
          child: Column(children: [
            Padding(padding: const EdgeInsets.all(12),
              child: Text(S(store.settings.english).t('اختر اللغة', 'Choose language'),
                style: Theme.of(sheet).textTheme.titleLarge)),
            Expanded(child: ListView(children: [
              for (final code in const ['auto', ...LanguageCatalog.codes])
                ListTile(
                  key: Key('language-$code'),
                  title: Text(LanguageCatalog.names[code] ?? code),
                  trailing: store.settings.languageCode == code
                    ? const Icon(Icons.check_circle, color: Colors.green) : null,
                  onTap: () => Navigator.pop(sheet, code),
                ),
            ])),
          ]),
        ),
      ),
    );
    if (selected == null || selected == store.settings.languageCode) return;
    store.settings.languageCode = selected;
    await store.saveSettings();
    S.activeLanguageCode = LanguageCatalog.resolved(
      selected, WidgetsBinding.instance.platformDispatcher.locale.toLanguageTag());
    if (notifications != null) {
      try {
        await notifications!.configureReminder(
          enabled: store.settings.notifyReminders,
          time: store.settings.reminderTime,
          english: store.settings.english,
        );
      } catch (_) { /* Never block language switching on notifications. */ }
    }
    onChanged?.call();
  }

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsetsDirectional.only(end: 8),
    child: Tooltip(
      message: S(store.settings.english).t('اختر اللغة', 'Choose language'),
      child: TextButton.icon(
        key: const Key('language-toggle'),
        onPressed: () => _choose(context),
        icon: const Icon(Icons.translate, size: 19),
        label: Text(LanguageCatalog.names[store.settings.languageCode] ?? 'Language'),
      ),
    ),
  );
}
