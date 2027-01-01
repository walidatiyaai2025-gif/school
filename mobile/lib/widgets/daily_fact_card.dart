import 'package:flutter/material.dart';
import '../core/brand.dart';
import '../core/strings.dart';
import '../services/daily_fact_service.dart';

class DailyFactCard extends StatelessWidget {
  const DailyFactCard({super.key, required this.service, required this.onOpen});
  final DailyFactService service;
  final VoidCallback onOpen;

  @override
  Widget build(BuildContext context) => ListenableBuilder(
    listenable: service,
    builder: (context, _) {
      final fact = service.today;
      if (fact == null) return const SizedBox.shrink();
      final s = S(S.activeLanguageCode != 'ar');
      return Padding(
        padding: const EdgeInsets.only(bottom: 8),
        child: Material(
          color: const Color(0xffe4f6f3),
          borderRadius: BorderRadius.circular(18),
          child: InkWell(
            key: const Key('home-daily-fact'),
            borderRadius: BorderRadius.circular(18),
            onTap: onOpen,
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
              child: Row(
                children: [
                  const Icon(
                    Icons.lightbulb_outline_rounded,
                    color: Color(0xff076656),
                    size: 30,
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                s.t('معلومة اليوم', 'Fact of the day'),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(
                                  color: Color(0xff076656),
                                  fontSize: 12,
                                  fontWeight: FontWeight.w800,
                                ),
                              ),
                            ),
                            Flexible(
                              child: Text(
                                s.t('اعرف الإجابة', 'See answer'),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(
                                  color: Brand.blue,
                                  fontSize: 12,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                            ),
                            const Icon(
                              Icons.chevron_right,
                              size: 18,
                              color: Brand.blue,
                            ),
                          ],
                        ),
                        const SizedBox(height: 4),
                        Text(
                          fact.question,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            color: Brand.navy,
                            fontSize: 15,
                            height: 1.35,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      );
    },
  );
}
