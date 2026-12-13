<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\Page;
use App\Models\Segment;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * Утверждённая структура и тексты к запуску (RU, EN, ET).
 * Безопасен для production и для повторного запуска:
 * - записи нет → создаётся целиком;
 * - запись есть → дописываются только пустые переводы, заполненные (в т. ч. правки из админки) не трогаются;
 * - системные страницы (home, about, contacts): язык заполняется, только если на нём пусты и intro, и body.
 * Запуск: php artisan db:seed --class=LaunchContentSeeder --force
 */
class LaunchContentSeeder extends Seeder
{
    public function run(): void
    {
        $services = [];
        foreach ($this->services() as $i => [$key, $slug, $title, $intro, $body, $metaTitle, $metaDescription]) {
            $services[$key] = $this->upsert(Service::class, $key, [
                'slug' => $slug,
                'title' => $title,
                'intro' => $intro,
                'body' => $body,
                'meta_title' => $metaTitle,
                'meta_description' => $metaDescription,
                'is_published' => true,
                'sort' => $i,
            ]);
        }

        foreach ($this->segments() as $i => [$key, $slug, $title, $intro, $body, $metaTitle, $metaDescription, $serviceKeys]) {
            $segment = $this->upsert(Segment::class, $key, [
                'slug' => $slug,
                'title' => $title,
                'intro' => $intro,
                'body' => $body,
                'meta_title' => $metaTitle,
                'meta_description' => $metaDescription,
                'is_published' => true,
                'sort' => $i,
            ]);

            if ($segment->wasRecentlyCreated) {
                $segment->services()->sync(array_map(fn (string $k) => $services[$k]->id, $serviceKeys));
            }
        }

        foreach ($this->packages() as $i => [$key, $serviceKey, $title, $description, $features, $price, $period, $featured]) {
            $this->upsert(Package::class, $key, [
                'service_id' => $services[$serviceKey]->id,
                'title' => $title,
                'description' => $description,
                'features' => $features,
                'price' => $price,
                'price_period' => $price === null ? null : $period,
                'is_featured' => $featured,
                'show_on_home' => true,
                'is_active' => true,
                'sort' => $i,
            ]);
        }

        foreach ($this->pages() as $key => $fields) {
            $page = Page::where('key', $key)->first();
            if ($page === null) {
                continue;
            }

            foreach (array_keys($fields['title']) as $locale) {
                if (filled($page->getTranslation('intro', $locale, false)) || filled($page->getTranslation('body', $locale, false))) {
                    continue;
                }
                foreach ($fields as $field => $values) {
                    $page->setTranslation($field, $locale, $values[$locale]);
                }
            }

            if ($page->isDirty()) {
                $page->save();
            }
        }
    }

    /**
     * Нет записи — создать целиком. Есть — дописать только пустые переводы; остальные поля не трогать.
     *
     * @param  class-string<Model>  $class
     */
    private function upsert(string $class, string $key, array $attributes): Model
    {
        $model = $class::firstOrNew(['key' => $key]);

        if (! $model->exists) {
            $model->fill($attributes)->save();

            return $model;
        }

        foreach ($model->getTranslatableAttributes() as $field) {
            foreach ((array) ($attributes[$field] ?? []) as $locale => $value) {
                if (blank($model->getTranslation($field, $locale, false)) && filled($value)) {
                    $model->setTranslation($field, $locale, $value);
                }
            }
        }

        if ($model->isDirty()) {
            $model->save();
        }

        return $model;
    }

    private function pages(): array
    {
        return [
            'home' => [
                'title' => $this->t(
                    'Финансовый партнёр для вашего бизнеса в Эстонии',
                    'Your financial partner for business in Estonia',
                    'Teie finantspartner äriks Eestis',
                ),
                'intro' => $this->t(
                    'Консультируем по налогам, финансам и развитию бизнеса и берём на себя бухгалтерию — чтобы вы занимались делом, а не отчётами. На русском, эстонском и английском.',
                    'We advise on taxes, finance and business development and take care of your accounting — so you can focus on your business, not on reports. In English, Estonian and Russian.',
                    'Nõustame maksude, rahanduse ja äri arendamise küsimustes ning võtame enda kanda raamatupidamise — et saaksite tegeleda äriga, mitte aruannetega. Eesti, inglise ja vene keeles.',
                ),
                'body' => $this->t(
                    $this->listBlock('Почему Klevers', [
                        'Сначала разбираемся в вашей ситуации, потом предлагаем решение — без лишних услуг.',
                        'Объясняем эстонские налоги понятным языком, на вашем языке.',
                        'Один партнёр для консультаций и учёта: бухгалтер знает ваши цели, консультант видит ваши цифры.',
                        'Пакеты с ценами заранее — без сюрпризов в счёте.',
                    ]),
                    $this->listBlock('Why Klevers', [
                        'We understand your situation first, then propose a solution — no unnecessary services.',
                        'We explain Estonian taxes in plain language, in your language.',
                        'One partner for advice and accounting: your accountant knows your goals, your consultant sees your numbers.',
                        'Packages with prices upfront — no surprises on the invoice.',
                    ]),
                    $this->listBlock('Miks Klevers', [
                        'Kõigepealt mõistame teie olukorda, siis pakume lahenduse — ilma üleliigsete teenusteta.',
                        'Selgitame Eesti makse lihtsas keeles ja teie keeles.',
                        'Üks partner nõustamiseks ja raamatupidamiseks: raamatupidaja teab teie eesmärke, nõustaja näeb teie numbreid.',
                        'Paketid ja hinnad on ette teada — arvel ei ole üllatusi.',
                    ]),
                ),
                'meta_title' => $this->t(
                    'Klevers — бухгалтерия и консультирование в Эстонии',
                    'Klevers — accounting and consulting in Estonia',
                    'Klevers — raamatupidamine ja nõustamine Eestis',
                ),
                'meta_description' => $this->t(
                    'Налоговое, финансовое и бизнес-консультирование, бухгалтерия для эстонских фирм. Пакеты с ценами, бесплатная консультация.',
                    'Tax, financial and business consulting, accounting for Estonian companies. Fixed-price packages, free consultation.',
                    'Maksu-, finants- ja ärinõustamine, raamatupidamine Eesti ettevõtetele. Fikseeritud hinnaga paketid, tasuta konsultatsioon.',
                ),
            ],
            'about' => [
                'title' => $this->t('О Klevers', 'About Klevers', 'Klevers'),
                'intro' => $this->t(
                    'Консалтинг и бухгалтерия для предпринимателей в Эстонии и ЕС.',
                    'Consulting and accounting for entrepreneurs in Estonia and the EU.',
                    'Nõustamine ja raamatupidamine ettevõtjatele Eestis ja ELis.',
                ),
                'body' => $this->t(
                    $this->body(
                        [null, 'Klevers — частная эстонская компания, работаем с 2018 года. Мы помогаем предпринимателям принимать финансовые решения спокойно: консультируем по налогам, финансам и развитию бизнеса и ведём бухгалтерию.'],
                        ['Наш подход.', 'Бухгалтерия для нас — не обязанность перед налоговой, а источник цифр для ваших решений. Поэтому мы сначала разбираемся в ситуации, объясняем без жаргона и только потом предлагаем услуги.'],
                        ['Языки.', 'Работаем на русском, эстонском и английском.'],
                        ['Команда.', 'Марина Шипунова, основатель и генеральный директор. Более 30 лет работает бухгалтером и финансовым менеджером в торговых, производственных, сервисных и некоммерческих компаниях. Опыт с разными клиентами помогает задавать правильные вопросы и быстро вникать в детали вашего бизнеса.'],
                    ),
                    $this->body(
                        [null, 'Klevers is a private Estonian company, operating since 2018. We help entrepreneurs make financial decisions with confidence: we advise on taxes, finance and business development and keep the books.'],
                        ['Our approach.', 'For us, accounting is not just an obligation to the tax office but a source of numbers for your decisions. So we first understand your situation, explain without jargon, and only then propose services.'],
                        ['Languages.', 'We work in English, Estonian and Russian.'],
                        ['Team.', 'Marina Shipunova, founder and CEO. More than 30 years of experience as an accountant and financial manager in trading, manufacturing, service and non-profit companies. Working with a wide range of clients helps her ask the right questions and quickly get to grips with the details of your business.'],
                    ),
                    $this->body(
                        [null, 'Klevers on Eesti eraettevõte, mis tegutseb alates 2018. aastast. Aitame ettevõtjatel teha finantsotsuseid rahulikult: nõustame maksude, rahanduse ja äri arendamise küsimustes ning peame raamatupidamist.'],
                        ['Meie lähenemine.', 'Meie jaoks ei ole raamatupidamine ainult kohustus maksuameti ees, vaid numbrite allikas teie otsustele. Seetõttu mõistame kõigepealt olukorda, selgitame ilma žargoonita ja alles siis pakume teenuseid.'],
                        ['Keeled.', 'Töötame eesti, inglise ja vene keeles.'],
                        ['Meeskond.', 'Marina Šipunova, asutaja ja juhatuse liige. Üle 30 aasta kogemust raamatupidaja ja finantsjuhina kaubandus-, tootmis-, teenindus- ja mittetulundusettevõtetes. Kogemus väga erinevate klientidega aitab esitada õigeid küsimusi ja kiiresti teie äri detailidesse süveneda.'],
                    ),
                ),
                'meta_title' => $this->t(
                    'О компании Klevers — консалтинг и бухгалтерия в Эстонии',
                    'About Klevers — consulting and accounting in Estonia',
                    'Klevers — nõustamine ja raamatupidamine Eestis',
                ),
                'meta_description' => $this->t(
                    'Klevers — консультации по налогам и финансам и бухгалтерия для предпринимателей в Эстонии и ЕС. Наш подход и команда.',
                    'Klevers — tax and financial advice and accounting for entrepreneurs in Estonia and the EU. Our approach and team.',
                    'Klevers — maksu- ja finantsnõustamine ning raamatupidamine ettevõtjatele Eestis ja ELis. Meie lähenemine ja meeskond.',
                ),
            ],
            'privacy' => require __DIR__.'/content/privacy.php',
            'contacts' => [
                'title' => $this->t('Свяжитесь с нами', 'Contact us', 'Võtke meiega ühendust'),
                'intro' => $this->t(
                    'Первая консультация 15–30 минут — бесплатно. Расскажите о своей ситуации, и мы ответим в течение рабочего дня.',
                    'Your first 15–30 minute consultation is free. Tell us about your situation and we will reply within one business day.',
                    'Esimene 15–30-minutiline konsultatsioon on tasuta. Kirjeldage oma olukorda ja vastame ühe tööpäeva jooksul.',
                ),
                'body' => $this->t(
                    $this->body([null, 'Оставьте заявку через форму или выберите удобное время в календаре.'])."\n".$this->listBlock(null, [
                        'Klevers OÜ, регистрикод 14418217',
                        'Адрес: Laeva 7, Tallinn',
                        'E-mail: info@klevers.eu',
                        'Телефон: +372 53402513',
                        'Часы работы: пн–пт 9:00–17:00 по таллинскому времени',
                        'Встречи: в офисе или онлайн, по договорённости',
                    ]),
                    $this->body([null, 'Submit a request using the form or pick a convenient time in the calendar.'])."\n".$this->listBlock(null, [
                        'Klevers OÜ, registry code 14418217',
                        'Address: Laeva 7, Tallinn',
                        'E-mail: info@klevers.eu',
                        'Phone: +372 53402513',
                        'Office hours: Mon–Fri 9:00–17:00 Tallinn time',
                        'Meetings: at the office or online, by arrangement',
                    ]),
                    $this->body([null, 'Saatke päring vormi kaudu või valige kalendrist sobiv aeg.'])."\n".$this->listBlock(null, [
                        'Klevers OÜ, registrikood 14418217',
                        'Aadress: Laeva 7, Tallinn',
                        'E-post: info@klevers.eu',
                        'Telefon: +372 53402513',
                        'Tööaeg: E–R 9:00–17:00',
                        'Kohtumised: kontoris või veebis, kokkuleppel',
                    ]),
                ),
                'meta_title' => $this->t(
                    'Контакты Klevers — бесплатная консультация',
                    'Contact Klevers — free consultation',
                    'Klevers kontakt — tasuta konsultatsioon',
                ),
                'meta_description' => $this->t(
                    'Запишитесь на бесплатную консультацию 15–30 минут. Консалтинг и бухгалтерия в Эстонии на русском, эстонском и английском.',
                    'Book a free 15–30 minute consultation. Consulting and accounting in Estonia in English, Estonian and Russian.',
                    'Broneerige tasuta 15–30-minutiline konsultatsioon. Nõustamine ja raamatupidamine Eestis eesti, inglise ja vene keeles.',
                ),
            ],
        ];
    }

    private function services(): array
    {
        return [
            [
                'tax',
                $this->t('nalogovoe-konsultirovanie', 'tax-consulting', 'maksunoustamine'),
                $this->t('Налоговое консультирование', 'Tax consulting', 'Maksunõustamine'),
                $this->t(
                    'Помогаем платить налоги в Эстонии корректно и без переплат: дивиденды, зарплата, НДС, операции с другими странами ЕС.',
                    'We help you pay taxes in Estonia correctly and without overpaying: dividends, salary, VAT, transactions with other EU countries.',
                    'Aitame tasuda makse Eestis õigesti ja ülemaksmiseta: dividendid, palk, käibemaks, tehingud teiste ELi riikidega.',
                ),
                $this->t(
                    $this->body(
                        ['Задача.', 'Эстонская налоговая система простая на словах, но ошибки в выплатах себе, НДС или сделках с другими странами обходятся дорого.'],
                        ['Что делаем.', 'Разбираем вашу ситуацию и планы; подсказываем, как выгоднее выплачивать себе доход — зарплатой или дивидендами; помогаем разобраться с применением налоговых льгот; объясняем, когда нужна регистрация в НДС и как работать с клиентами из других стран ЕС; отвечаем на вопросы перед важными решениями.'],
                        ['Результат.', 'Вы знаете, сколько и когда платить, и не боитесь писем из Maksu- ja Tolliamet.'],
                        [null, 'Важно: мы консультируем по налогам Эстонии. Налоги и учёт в других странах не ведём.'],
                    ),
                    $this->body(
                        ['The problem.', "Estonia's tax system sounds simple, but mistakes in paying yourself, VAT or cross-border deals are costly."],
                        ['What we do.', 'We review your situation and plans; advise whether to pay yourself through salary or dividends; help you apply available tax reliefs; explain when VAT registration is required and how to work with clients from other EU countries; answer your questions before important decisions.'],
                        ['The result.', 'You know how much to pay and when, and letters from the Tax and Customs Board no longer worry you.'],
                        [null, 'Note: we advise on Estonian taxes only. We do not handle taxes or accounting in other countries.'],
                    ),
                    $this->body(
                        ['Probleem.', 'Eesti maksusüsteem on sõnades lihtne, kuid vead endale väljamaksetes, käibemaksus või välisriikidega tehtavates tehingutes lähevad kalliks.'],
                        ['Mida teeme.', 'Analüüsime teie olukorda ja plaane; soovitame, kas maksta endale tulu palga või dividendidena; aitame kasutada maksusoodustusi; selgitame, millal on vaja käibemaksukohustuslaseks registreeruda ja kuidas töötada teiste ELi riikide klientidega; vastame küsimustele enne olulisi otsuseid.'],
                        ['Tulemus.', 'Teate, kui palju ja millal maksta, ning Maksu- ja Tolliameti kirjad ei tekita enam muret.'],
                        [null, 'Oluline: nõustame ainult Eesti maksude osas. Teiste riikide makse ja raamatupidamist me ei korralda.'],
                    ),
                ),
                $this->t('Налоговое консультирование в Эстонии — Klevers', 'Tax consulting in Estonia — Klevers', 'Maksunõustamine Eestis — Klevers'),
                $this->t(
                    'Консультации по налогам Эстонии: дивиденды, зарплата, НДС, сделки в ЕС. На русском, эстонском и английском.',
                    'Advice on Estonian taxes: dividends, salary, VAT, EU transactions. In English, Estonian and Russian.',
                    'Nõustamine Eesti maksude teemal: dividendid, palk, käibemaks, ELi tehingud. Eesti, inglise ja vene keeles.',
                ),
            ],
            [
                'business',
                $this->t('biznes-konsultirovanie', 'business-consulting', 'arinoustamine'),
                $this->t('Бизнес-консультирование', 'Business consulting', 'Ärinõustamine'),
                $this->t(
                    'Помогаем начать и развивать бизнес: форма предприятия, регистрация фирмы, бизнес-план, бюджет.',
                    'We help you start and grow a business: legal form, company registration, business plan, budget.',
                    'Aitame alustada ja arendada äri: ettevõtlusvorm, ettevõtte registreerimine, äriplaan, eelarve.',
                ),
                $this->t(
                    $this->body(
                        ['Задача.', 'Бизнес растёт, а решения принимаются «на глаз»; или только стартует, и непонятно, с чего начать.'],
                        ['Что делаем.', 'Помогаем выбрать форму предпринимательства; сопровождаем регистрацию новой фирмы; объясняем, как вести бизнес в Эстонии; составляем бизнес-план и бюджет; считаем цены и точку безубыточности.'],
                        ['Результат.', 'Понятный план и решения, опирающиеся на цифры.'],
                    ),
                    $this->body(
                        ['The problem.', "Your business is growing but decisions are made by gut feeling — or you are just starting and don't know where to begin."],
                        ['What we do.', 'We help you choose the legal form; support you through registering a new company; explain how business works in Estonia; prepare a business plan and budget; calculate prices and the break-even point.'],
                        ['The result.', 'A clear plan and decisions backed by numbers.'],
                    ),
                    $this->body(
                        ['Probleem.', 'Äri kasvab, kuid otsuseid tehakse kõhutunde järgi — või alles alustate ega tea, millest peale hakata.'],
                        ['Mida teeme.', 'Aitame valida ettevõtlusvormi; toetame uue ettevõtte registreerimisel; selgitame, kuidas Eestis äri ajada; koostame äriplaani ja eelarve; arvutame hinnad ja tasuvuspunkti.'],
                        ['Tulemus.', 'Selge plaan ja numbritel põhinevad otsused.'],
                    ),
                ),
                $this->t('Бизнес-консультирование для малого бизнеса в Эстонии — Klevers', 'Business consulting for small businesses in Estonia — Klevers', 'Ärinõustamine väikeettevõtetele Eestis — Klevers'),
                $this->t(
                    'Поможем запустить и развить бизнес в Эстонии: форма предприятия, регистрация, бизнес-план, бюджет. Первая консультация бесплатно.',
                    'We help you start and grow a business in Estonia: legal form, registration, business plan, budget. First consultation free.',
                    'Aitame alustada ja arendada äri Eestis: ettevõtlusvorm, registreerimine, äriplaan, eelarve. Esimene konsultatsioon tasuta.',
                ),
            ],
            [
                'budget',
                $this->t('byudzhetnoe-planirovanie', 'budget-planning', 'eelarve-planeerimine'),
                $this->t('Бюджетное планирование', 'Budget planning', 'Eelarve planeerimine'),
                $this->t(
                    'Бюджет компании или проекта и платёжный календарь: заранее видно, сколько заработаете, потратите и сможете выплатить себе.',
                    'A company or project budget and a payment calendar: see in advance how much you will earn, spend and be able to pay yourself.',
                    'Ettevõtte või projekti eelarve ja maksekalender: näete ette, kui palju teenite, kulutate ja saate endale välja maksta.',
                ),
                $this->t(
                    $this->body(
                        ['Задача.', 'Непонятно, сколько можно потратить на развитие и сколько выплатить себе; крупные платежи застают врасплох.'],
                        ['Что делаем.', 'Составляем бюджет доходов и расходов на год — для всей компании или отдельного проекта; строим платёжный календарь; считаем сценарии под новые проекты; пересматриваем бюджет по ходу года.'],
                        ['Результат.', 'Вы знаете, сколько денег будет через три месяца, и планируете расходы заранее.'],
                    ),
                    $this->body(
                        ['The problem.', "It's unclear how much you can invest in growth and how much to pay yourself; large payments catch you off guard."],
                        ['What we do.', 'We build an annual income and expense budget — for the whole company or a single project; set up a payment calendar; model scenarios for new projects; revise the budget during the year.'],
                        ['The result.', 'You know how much money you will have in three months and plan expenses ahead.'],
                    ),
                    $this->body(
                        ['Probleem.', 'Pole selge, kui palju saab kulutada arendusele ja kui palju endale välja maksta; suured maksed tulevad ootamatult.'],
                        ['Mida teeme.', 'Koostame aasta tulude ja kulude eelarve — kogu ettevõttele või eraldi projektile; koostame maksekalendri; arvutame stsenaariumid uutele projektidele; vaatame eelarve aasta jooksul üle.'],
                        ['Tulemus.', 'Teate, kui palju raha on kolme kuu pärast, ja planeerite kulud ette.'],
                    ),
                ),
                $this->t('Бюджетное планирование для малого бизнеса в Эстонии — Klevers', 'Budget planning for small businesses in Estonia — Klevers', 'Eelarve planeerimine väikeettevõtetele Eestis — Klevers'),
                $this->t(
                    'Бюджет компании или проекта, платёжный календарь и сценарии для малого бизнеса в Эстонии. Первая консультация бесплатно.',
                    'Company or project budget, payment calendar and scenarios for small businesses in Estonia. First consultation free.',
                    'Ettevõtte või projekti eelarve, maksekalender ja stsenaariumid väikeettevõtetele Eestis. Esimene konsultatsioon tasuta.',
                ),
            ],
            [
                'accounting',
                $this->t('buhgalteriya', 'accounting', 'raamatupidamine'),
                $this->t('Бухгалтерское обслуживание', 'Accounting services', 'Raamatupidamisteenus'),
                $this->t(
                    'Ведём бухгалтерию эстонских фирм целиком: первичка, декларации, зарплата, годовой отчёт. Восстанавливаем запущенный учёт.',
                    'Full accounting for Estonian companies: source documents, tax returns, payroll, annual report. We also restore neglected bookkeeping.',
                    'Eesti ettevõtete täielik raamatupidamine: algdokumendid, deklaratsioonid, palgaarvestus, majandusaasta aruanne. Taastame ka hooletusse jäänud raamatupidamise.',
                ),
                $this->t(
                    $this->body(
                        ['Задача.', 'Учёт забирает время, а пропущенная декларация или годовой отчёт — это штрафы.'],
                        ['Что делаем.', 'Обрабатываем первичные документы; сдаём ежемесячные декларации (TSD, НДС); считаем зарплату; готовим годовой отчёт для Регистра компаний; восстанавливаем запущенную бухгалтерию.'],
                        ['Результат.', 'Отчётность сдана вовремя, а цифры учёта понятны и работают на ваши решения, а не только на налоговую.'],
                    ),
                    $this->body(
                        ['The problem.', 'Bookkeeping takes time, and a missed return or annual report means fines.'],
                        ['What we do.', 'We process source documents; file monthly returns (TSD, VAT); run payroll; prepare the annual report for the Commercial Register; restore neglected bookkeeping.'],
                        ['The result.', 'Reports are filed on time, and your numbers are clear and support your decisions — not just the tax office.'],
                    ),
                    $this->body(
                        ['Probleem.', 'Raamatupidamine võtab aega ning tähtaegselt esitamata deklaratsioon või aastaaruanne tähendab trahve.'],
                        ['Mida teeme.', 'Töötleme algdokumente; esitame igakuised deklaratsioonid (TSD, KMD); arvestame palga; koostame majandusaasta aruande Äriregistrile; taastame hooletusse jäänud raamatupidamise.'],
                        ['Tulemus.', 'Aruanded on esitatud õigeaegselt ning numbrid on arusaadavad ja toetavad teie otsuseid, mitte ainult maksuametit.'],
                    ),
                ),
                $this->t('Бухгалтерские услуги в Эстонии — Klevers', 'Accounting services in Estonia — Klevers', 'Raamatupidamisteenus Eestis — Klevers'),
                $this->t(
                    'Бухгалтерия для эстонских фирм: первичка, TSD и НДС, зарплата, годовой отчёт. Пакеты с фиксированной ценой.',
                    'Accounting for Estonian companies: source documents, TSD and VAT, payroll, annual report. Fixed-price packages.',
                    'Raamatupidamine Eesti ettevõtetele: algdokumendid, TSD ja KMD, palgaarvestus, majandusaasta aruanne. Fikseeritud hinnaga paketid.',
                ),
            ],
            [
                'financial-management',
                $this->t('finansovyy-menedzhment', 'financial-management', 'finantsjuhtimine'),
                $this->t('Финансовый менеджмент', 'Financial management', 'Finantsjuhtimine'),
                $this->t(
                    'Управленческий учёт и регулярный разбор цифр — финансовый директор на аутсорсе для малого бизнеса.',
                    'Management reporting and regular reviews of your numbers — an outsourced CFO for small businesses.',
                    'Juhtimisarvestus ja numbrite regulaarne läbivaatamine — väikeettevõtte finantsjuht allhanke korras.',
                ),
                $this->t(
                    $this->body(
                        ['Задача.', 'Прибыль на бумаге есть, а денег на счёте не хватает; решения принимаются без цифр.'],
                        ['Что делаем.', 'Настраиваем управленческие отчёты — доходы, расходы, денежный поток; следим за финансовым положением компании; раз в месяц или квартал разбираем цифры вместе с вами.'],
                        ['Результат.', 'Вы видите, где бизнес зарабатывает и где теряет деньги.'],
                    ),
                    $this->body(
                        ['The problem.', "You're profitable on paper but short of cash; decisions are made without numbers."],
                        ['What we do.', "We set up management reports — income, expenses, cash flow; monitor the company's financial position; review the numbers with you monthly or quarterly."],
                        ['The result.', 'You see where the business makes money and where it loses it.'],
                    ),
                    $this->body(
                        ['Probleem.', 'Paberil on kasum olemas, kuid kontol raha ei jätku; otsuseid tehakse ilma numbriteta.'],
                        ['Mida teeme.', 'Seadistame juhtimisaruanded — tulud, kulud, rahavood; jälgime ettevõtte finantsseisu; vaatame numbrid koos teiega läbi kord kuus või kvartalis.'],
                        ['Tulemus.', 'Näete, kus äri teenib ja kus kaotab raha.'],
                    ),
                ),
                $this->t('Финансовый менеджмент и управленческий учёт — Klevers', 'Financial management and management accounting — Klevers', 'Finantsjuhtimine ja juhtimisarvestus — Klevers'),
                $this->t(
                    'Управленческие отчёты, денежный поток и регулярный разбор цифр для малого бизнеса в Эстонии. Финдиректор на аутсорсе.',
                    'Management reports, cash flow and regular reviews of your numbers for small businesses in Estonia. Outsourced CFO.',
                    'Juhtimisaruanded, rahavood ja numbrite regulaarne läbivaatamine väikeettevõtetele Eestis. Finantsjuht allhanke korras.',
                ),
            ],
            [
                'non-resident',
                $this->t('soprovozhdenie-kompaniy-nerezidentov', 'non-resident-companies', 'mitteresidentide-ettevotted'),
                $this->t('Сопровождение компаний нерезидентов', 'Support for non-resident owned companies', 'Mitteresidentidest omanike ettevõtete teenindamine'),
                $this->t(
                    'Для владельцев эстонских фирм, которые живут за пределами Эстонии: представительство в банке и госорганах, бухгалтерия, налоги Эстонии.',
                    'For owners of Estonian companies living outside Estonia: representation with banks and authorities, accounting, Estonian taxes.',
                    'Eesti ettevõtete omanikele, kes elavad väljaspool Eestit: esindamine pangas ja ametiasutustes, raamatupidamine, Eesti maksud.',
                ),
                $this->t(
                    $this->body(
                        ['Задача.', 'Фирма зарегистрирована в Эстонии, а владелец живёт за границей: общение с банком, налоговой и регистрами на расстоянии отнимает время и нервы.'],
                        ['Что делаем.', 'Представляем вас в банке, Налогово-таможенном департаменте и других регистрах; по желанию ведём бухгалтерию.'],
                        ['Результат.', 'Фирма в порядке перед государством и банком, а вы управляете ею удалённо.'],
                        [null, 'Важно: работаем с фирмами, у которых уже есть юридический адрес в Эстонии.'],
                    ),
                    $this->body(
                        ['The problem.', 'Your company is registered in Estonia but you live abroad: dealing with the bank, the tax office and registers remotely takes time and effort.'],
                        ['What we do.', 'We represent you with the bank, the Estonian Tax and Customs Board and other registers; keep your books if you wish.'],
                        ['The result.', 'Your company is in good standing with the authorities and the bank, and you manage it remotely.'],
                        [null, 'Note: we work with companies that already have a registered address in Estonia.'],
                    ),
                    $this->body(
                        ['Probleem.', 'Ettevõte on registreeritud Eestis, kuid omanik elab välismaal: suhtlus panga, maksuameti ja registritega eemalt võtab aega ja närve.'],
                        ['Mida teeme.', 'Esindame teid pangas, Maksu- ja Tolliametis ning teistes registrites; soovi korral peame raamatupidamist.'],
                        ['Tulemus.', 'Ettevõte on riigi ja panga ees korras ning saate seda juhtida eemalt.'],
                        [null, 'Oluline: töötame ettevõtetega, millel on juba Eestis juriidiline aadress.'],
                    ),
                ),
                $this->t('Сопровождение эстонских компаний нерезидентов — Klevers', 'Support for non-resident owned Estonian companies — Klevers', 'Mitteresidentidest omanike Eesti ettevõtete teenindamine — Klevers'),
                $this->t(
                    'Представительство в банке и налоговой, бухгалтерия и налоги для эстонских фирм, чьи владельцы живут за границей.',
                    'Representation with banks and the tax office, accounting and taxes for Estonian companies whose owners live abroad.',
                    'Esindamine pangas ja maksuametis, raamatupidamine ja maksud Eesti ettevõtetele, mille omanikud elavad välismaal.',
                ),
            ],
            [
                'aml-kyc',
                $this->t('aml-kyc-i-proverka-uchyota', 'aml-kyc-accounting-review', 'aml-kyc-ja-raamatupidamise-kontroll'),
                $this->t('AML/KYC-консультирование и проверка учёта', 'AML/KYC consulting and accounting review', 'AML/KYC nõustamine ja raamatupidamise kontroll'),
                $this->t(
                    'Помогаем выполнить требования AML/KYC и проверяем, в порядке ли бухгалтерия.',
                    'We help you meet AML/KYC requirements and check whether your bookkeeping is in order.',
                    'Aitame täita AML/KYC nõudeid ja kontrollime, kas raamatupidamine on korras.',
                ),
                $this->t(
                    $this->body(
                        ['Задача.', 'Банки и партнёры всё строже проверяют клиентов, а ошибки в учёте всплывают при проверке налоговой или смене бухгалтера.'],
                        ['Что делаем.', 'Консультируем по требованиям AML/KYC; помогаем подготовить документы для банка и партнёров; проверяем бухгалтерию и отчётность и даём список исправлений.'],
                        ['Результат.', 'Вы готовы к вопросам банка и налоговой.'],
                    ),
                    $this->body(
                        ['The problem.', 'Banks and partners vet clients ever more strictly, and accounting errors surface during a tax audit or when you change accountants.'],
                        ['What we do.', 'We advise on AML/KYC requirements; help prepare documents for banks and partners; review your bookkeeping and reports and give you a list of corrections.'],
                        ['The result.', "You're ready for questions from the bank and the tax office."],
                    ),
                    $this->body(
                        ['Probleem.', 'Pangad ja partnerid kontrollivad kliente üha rangemalt ning raamatupidamise vead tulevad välja maksukontrollis või raamatupidaja vahetusel.'],
                        ['Mida teeme.', 'Nõustame AML/KYC nõuete osas; aitame koostada dokumente pangale ja partneritele; kontrollime raamatupidamist ja aruandlust ning anname paranduste nimekirja.'],
                        ['Tulemus.', 'Olete valmis panga ja maksuameti küsimusteks.'],
                    ),
                ),
                $this->t('AML/KYC-консультирование и проверка учёта в Эстонии — Klevers', 'AML/KYC consulting and accounting review in Estonia — Klevers', 'AML/KYC nõustamine ja raamatupidamise kontroll Eestis — Klevers'),
                $this->t(
                    'Консультации по AML/KYC, документы для банка, проверка бухгалтерии и отчётности эстонских фирм.',
                    'AML/KYC advice, documents for banks, review of bookkeeping and reports for Estonian companies.',
                    'AML/KYC nõustamine, dokumendid pangale, raamatupidamise ja aruandluse kontroll Eesti ettevõtetele.',
                ),
            ],
        ];
    }

    private function segments(): array
    {
        return [
            [
                'starting',
                $this->t('nachinayu-biznes', 'starting-a-business', 'alustan-ari'),
                $this->t('Начинаю бизнес', 'Starting a business', 'Alustan äri'),
                $this->t(
                    'Первый год без лишних ошибок: от выбора формы предпринимательства до первого годового отчёта.',
                    'Your first year without costly mistakes: from choosing a legal form to your first annual report.',
                    'Esimene aasta ilma kulukate vigadeta: ettevõtlusvormi valikust esimese majandusaasta aruandeni.',
                ),
                $this->t(
                    $this->body([null, 'Открыть фирму в Эстонии просто, сложнее понять, что делать дальше. Мы объясняем понятным языком, какие налоги платит фирма, как выплачивать себе деньги, какие сроки нельзя пропускать, и берём на себя учёт по цене, которая подходит начинающему бизнесу. Поможем и с регистрацией фирмы.']),
                    $this->body([null, 'Opening a company in Estonia is easy; knowing what to do next is harder. We explain in plain language which taxes your company pays, how to pay yourself and which deadlines you must not miss — and we take over your bookkeeping at a price that suits a new business. We can also help you register the company.']),
                    $this->body([null, 'Ettevõtte avamine Eestis on lihtne, keerulisem on aru saada, mida edasi teha. Selgitame lihtsas keeles, milliseid makse ettevõte maksab, kuidas endale raha välja maksta ja milliseid tähtaegu ei tohi maha magada — ning võtame raamatupidamise enda kanda alustavale ettevõttele sobiva hinnaga. Aitame ka ettevõtte registreerimisel.']),
                ),
                $this->t('Начать бизнес в Эстонии: бухгалтерия и консультации — Klevers', 'Start a business in Estonia: accounting and consulting — Klevers', 'Äri alustamine Eestis: raamatupidamine ja nõustamine — Klevers'),
                $this->t(
                    'Помогаем начинающим предпринимателям в Эстонии: налоги, сроки, недорогая бухгалтерия. На русском языке.',
                    'We help new entrepreneurs in Estonia: taxes, deadlines, affordable accounting. In English, Estonian and Russian.',
                    'Aitame alustavaid ettevõtjaid Eestis: maksud, tähtajad, soodne raamatupidamine. Eesti, inglise ja vene keeles.',
                ),
                ['accounting', 'tax', 'business'],
            ],
            [
                'running',
                $this->t('moy-biznes-rabotaet', 'my-business-is-running', 'minu-ari-tootab'),
                $this->t('Мой бизнес работает', 'My business is running', 'Minu äri töötab'),
                $this->t(
                    'Контроль над деньгами и налогами, когда бизнес уже идёт.',
                    'Control over cash and taxes once your business is up and running.',
                    'Kontroll raha ja maksude üle, kui äri juba käib.',
                ),
                $this->t(
                    $this->body([null, 'Когда бизнес растёт, вопросы меняются: хватит ли денег через месяц, как снизить налоговую нагрузку законно, куда вложить прибыль. Мы строим бюджет и платёжный календарь, ведём учёт и регулярно разбираем с вами цифры — как финансовый директор, но без зарплаты в штате.']),
                    $this->body([null, 'As a business grows, the questions change: will there be enough cash next month, how to reduce the tax burden legally, where to invest profits. We build a budget and payment calendar, keep your books and regularly review the numbers with you — like a CFO, without a full-time salary.']),
                    $this->body([null, 'Äri kasvades muutuvad küsimused: kas raha jätkub järgmisel kuul, kuidas maksukoormust seaduslikult vähendada, kuhu kasumit investeerida. Koostame eelarve ja maksekalendri, peame raamatupidamist ja vaatame koos teiega regulaarselt numbrid läbi — nagu finantsjuht, kuid ilma täiskohaga palgata.']),
                ),
                $this->t('Финансы и учёт для малого бизнеса в Эстонии — Klevers', 'Finance and accounting for small businesses in Estonia — Klevers', 'Rahandus ja raamatupidamine väikeettevõtetele Eestis — Klevers'),
                $this->t(
                    'Бюджет, платёжный календарь, налоги и бухгалтерия для действующего бизнеса. Финдиректор на аутсорсе.',
                    'Budget, payment calendar, taxes and accounting for established businesses. Outsourced CFO.',
                    'Eelarve, maksekalender, maksud ja raamatupidamine tegutsevale ettevõttele. Finantsjuht allhanke korras.',
                ),
                ['budget', 'financial-management', 'accounting', 'aml-kyc'],
            ],
            [
                'international',
                $this->t('inostrannym-klientam', 'international-clients', 'valisklientidele'),
                $this->t('Иностранным клиентам', 'International clients', 'Välisklientidele'),
                $this->t(
                    'Эстонская фирма для жителей ЕС: ведём учёт и объясняем налоги, пока вы работаете удалённо.',
                    'An Estonian company for EU residents: we keep your books and explain the taxes while you work remotely.',
                    'Eesti ettevõte ELi elanikule: peame raamatupidamist ja selgitame makse, kui töötate eemalt.',
                ),
                $this->t(
                    $this->body(
                        [null, 'У вас эстонская фирма, а вы живёте в другой стране ЕС? Мы представляем фирму в банке и налоговой, ведём бухгалтерию и объясняем эстонские налоги и НДС — на русском, английском или эстонском. С вами работает живой бухгалтер, а не конвейер.'],
                        [null, 'Важно: мы ведём только эстонские фирмы. Налоги и учёт в стране вашего проживания — вне наших услуг.'],
                        [null, 'Нужна готовая фирма? Напишите нам — подберём вариант по запросу.'],
                    ),
                    $this->body(
                        [null, 'Do you own an Estonian company but live in another EU country? We represent your company with the bank and the tax office, keep your books and explain Estonian taxes and VAT — in English, Russian or Estonian. You work with a real accountant, not a conveyor belt.'],
                        [null, 'Note: we only serve Estonian companies. Taxes and accounting in your country of residence are outside our services.'],
                        [null, 'Need a ready-made company? Contact us — we will find an option on request.'],
                    ),
                    $this->body(
                        [null, 'Teil on Eesti ettevõte, kuid elate teises ELi riigis? Esindame ettevõtet pangas ja maksuametis, peame raamatupidamist ning selgitame Eesti makse ja käibemaksu — inglise, vene või eesti keeles. Teiega töötab päris raamatupidaja, mitte konveier.'],
                        [null, 'Oluline: teenindame ainult Eesti ettevõtteid. Teie elukohariigi maksud ja raamatupidamine ei kuulu meie teenuste hulka.'],
                        [null, 'Vajate valmisettevõtet? Võtke meiega ühendust — leiame päringu peale sobiva variandi.'],
                    ),
                ),
                $this->t('Бухгалтерия эстонской фирмы для жителей ЕС — Klevers', 'Accounting for Estonian companies of EU residents — Klevers', 'ELi elanike Eesti ettevõtete raamatupidamine — Klevers'),
                $this->t(
                    'Ведём эстонские фирмы клиентов из ЕС удалённо: представительство в банке и налоговой, бухгалтерия, налоги Эстонии. На русском, английском и эстонском.',
                    'We serve Estonian companies of EU clients remotely: representation with the bank and tax office, accounting, Estonian taxes. In English, Russian and Estonian.',
                    'Teenindame ELi klientide Eesti ettevõtteid eemalt: esindamine pangas ja maksuametis, raamatupidamine, Eesti maksud. Inglise, vene ja eesti keeles.',
                ),
                ['non-resident', 'accounting', 'tax'],
            ],
        ];
    }

    private function packages(): array
    {
        $report = [
            ['ежемесячный управленческий отчёт', 'консультация раз в квартал'],
            ['monthly management report', 'quarterly consultation'],
            ['igakuine juhtimisaruanne', 'konsultatsioon kord kvartalis'],
        ];

        return [
            [
                'start', 'accounting',
                $this->t('Start', 'Start', 'Start'),
                $this->t('Начинающие, фирмы без сотрудников', 'New companies, no employees', 'Alustavad ettevõtted, töötajateta'),
                $this->t(
                    ['до 10 документов в месяц', 'декларации TSD', 'годовой отчёт', 'ответы на вопросы по учёту'],
                    ['up to 10 documents per month', 'TSD returns', 'annual report', 'answers to accounting questions'],
                    ['kuni 10 dokumenti kuus', 'TSD deklaratsioonid', 'majandusaasta aruanne', 'vastused raamatupidamisküsimustele'],
                ),
                '60.00', 'month', false,
            ],
            [
                'start-plus', 'accounting',
                $this->t('Start+', 'Start+', 'Start+'),
                $this->t('Начинающие и продолжающие, налогообязанные', 'New and growing VAT-registered companies', 'Alustavad ja tegutsevad käibemaksukohustuslased'),
                $this->t(
                    ['всё из «Start»', 'до 20 документов', 'зарплата до 2 сотрудников', 'декларации TSD и KMD', ...$report[0]],
                    ['everything in Start', 'up to 20 documents', 'payroll for up to 2 employees', 'TSD and KMD returns', ...$report[1]],
                    ['kõik paketist Start', 'kuni 20 dokumenti', 'palgaarvestus kuni 2 töötajale', 'TSD ja KMD deklaratsioonid', ...$report[2]],
                ),
                '115.00', 'month', true,
            ],
            [
                'business', 'accounting',
                $this->t('Business', 'Business', 'Business'),
                $this->t('Действующий малый бизнес', 'Established small businesses', 'Tegutsev väikeettevõte'),
                $this->t(
                    ['всё из «Start+»', 'до 100 документов', 'зарплата до 10 сотрудников', ...$report[0]],
                    ['everything in Start+', 'up to 100 documents', 'payroll for up to 10 employees', ...$report[1]],
                    ['kõik paketist Start+', 'kuni 100 dokumenti', 'palgaarvestus kuni 10 töötajale', ...$report[2]],
                ),
                '250.00', 'month', false,
            ],
            [
                'business-plus', 'accounting',
                $this->t('Business+', 'Business+', 'Business+'),
                $this->t('Действующий бизнес: производство, торговля, 10+ работников', 'Established businesses: manufacturing, trade, 10+ employees', 'Tegutsev ettevõte: tootmine, kaubandus, 10+ töötajat'),
                $this->t(
                    ['всё из «Business»', '100+ документов', 'зарплата 10+ сотрудников', ...$report[0]],
                    ['everything in Business', '100+ documents', 'payroll for 10+ employees', ...$report[1]],
                    ['kõik paketist Business', '100+ dokumenti', 'palgaarvestus 10+ töötajale', ...$report[2]],
                ),
                null, null, false,
            ],
            [
                'consultation', 'tax',
                $this->t('Консультация', 'Consultation', 'Konsultatsioon'),
                $this->t('Налоговое или бизнес-консультирование, все сегменты', 'Tax or business consulting, all segments', 'Maksu- või ärinõustamine, kõik segmendid'),
                $this->t(
                    ['разбор вашей ситуации', 'письменные выводы и рекомендации'],
                    ['review of your situation', 'written conclusions and recommendations'],
                    ['teie olukorra analüüs', 'kirjalikud järeldused ja soovitused'],
                ),
                '75.00', 'hour', false,
            ],
        ];
    }

    /** @param array{0: ?string, 1: string} ...$paragraphs [подпись жирным или null, текст] */
    private function body(array ...$paragraphs): string
    {
        return implode("\n", array_map(
            fn (array $p) => '<p>'.($p[0] !== null ? '<strong>'.e($p[0]).'</strong> ' : '').e($p[1]).'</p>',
            $paragraphs,
        ));
    }

    /** @param list<string> $items */
    private function listBlock(?string $heading, array $items): string
    {
        return ($heading !== null ? '<h2>'.e($heading)."</h2>\n" : '')
            .'<ul>'.implode('', array_map(fn (string $item) => '<li>'.e($item).'</li>', $items)).'</ul>';
    }

    private function t(mixed $ru, mixed $en, mixed $et): array
    {
        return ['ru' => $ru, 'en' => $en, 'et' => $et];
    }
}
