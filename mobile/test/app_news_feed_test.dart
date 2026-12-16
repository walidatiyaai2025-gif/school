import 'package:flutter_test/flutter_test.dart';
import 'package:school_pdf/widgets/app_news_ticker.dart';
import 'package:school_pdf/core/language_catalog.dart';

void main() {
  test('disabled news is empty and invalid destinations are not links', () {
    expect(AppNewsFeed.parse({'enabled':false,'items':[{'text':'ignored'}]}).items,isEmpty);
    final feed=AppNewsFeed.parse({'enabled':true,'speed':1000,'items':[
      {'text':'PDF','destination':'device_pdf'},
      {'text':'Unsafe','destination':'https://example.invalid'},
      {'text':'','destination':'games'},
    ]});
    expect(feed.speed,100);
    expect(feed.items.map((i)=>i.destination),['device_pdf','text']);
  });
  test('all supported locales have news titles', () {
    for (final code in LanguageCatalog.codes) {
      expect(AppNewsTicker.title(code),isNotEmpty);
      if (code!='en') expect(AppNewsTicker.title(code),isNot('App News'));
    }
  });
}
