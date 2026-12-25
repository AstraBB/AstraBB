<?php

namespace Database\Seeders;

use App\Models\Board;
use App\Models\CalendarEvent;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\Post;
use App\Models\PostReport;
use App\Models\PostThank;
use App\Models\PrivateMessage;
use App\Models\ShoutboxMessage;
use App\Models\Style;
use App\Models\Thread;
use App\Models\ThreadRating;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $adminGroup = UserGroup::where('title', 'Administratoren')->firstOrFail();
        $smodGroup = UserGroup::where('title', 'Super-Moderatoren')->firstOrFail();
        $modGroup = UserGroup::where('title', 'Moderatoren')->firstOrFail();
        $memberGroup = UserGroup::where('title', 'Registrierte Benutzer')->firstOrFail();
        $defaultStyle = Style::where('is_default', true)->first();

        $userSpecs = [
            ['name' => 'SModLisa', 'email' => 'lisa@obb-fanprojekt.local', 'group' => $smodGroup, 'location' => 'München', 'icq' => '219-402-118', 'homepage' => 'https://example.org', 'sig' => '[color=green][b]Super-Moderatorin[/b][/color] • Bei Fragen einfach melden :)', 'online' => 2, 'bday' => null],
            ['name' => 'ModTobi', 'email' => 'tobi@obb-fanprojekt.local', 'group' => $modGroup, 'location' => 'Köln', 'icq' => '305-881-492', 'homepage' => null, 'sig' => '[i]Erst suchen, dann posten![/i] ;)', 'online' => 6, 'bday' => now()->subYears(29)->toDateString()],
            ['name' => 'ModKathi', 'email' => 'kathi@obb-fanprojekt.local', 'group' => $modGroup, 'location' => 'Stuttgart', 'icq' => '198-774-205', 'homepage' => null, 'sig' => 'Moderation Technik & Community :thumbsup:', 'online' => 45, 'bday' => now()->addDays(4)->subYears(27)->toDateString()],
            ['name' => 'PixelSchmied', 'email' => 'pixel@obb-fanprojekt.local', 'group' => $memberGroup, 'location' => 'Dresden', 'icq' => '412-003-887', 'homepage' => 'https://laravel.com', 'sig' => '[b]Pixel-Grafiker seit 2004[/b] • Buttons, Ränge & Avatare', 'online' => 3, 'bday' => now()->subYears(34)->toDateString()],
            ['name' => 'CodeBauer', 'email' => 'code@obb-fanprojekt.local', 'group' => $memberGroup, 'location' => 'Leipzig', 'icq' => '284-551-990', 'homepage' => null, 'sig' => '[code]if ($coffee === 0) { sleep(); }[/code]', 'online' => 9, 'bday' => now()->addDays(9)->subYears(31)->toDateString()],
            ['name' => 'Nostalgie99', 'email' => 'nostalgie@obb-fanprojekt.local', 'group' => $memberGroup, 'location' => 'Wien', 'icq' => '155-320-614', 'homepage' => null, 'sig' => 'AstraBB 1.0.0 war und bleibt das beste Forum aller Zeiten! :D', 'online' => 11, 'bday' => null],
            ['name' => 'ForenFuchs', 'email' => 'fuchs@obb-fanprojekt.local', 'group' => $memberGroup, 'location' => 'Zürich', 'icq' => null, 'homepage' => null, 'sig' => 'Immer auf der Suche nach guten Diskussionen.', 'online' => 120, 'bday' => null],
            ['name' => 'DarkKnight', 'email' => 'knight@obb-fanprojekt.local', 'group' => $memberGroup, 'location' => 'Frankfurt', 'icq' => '390-112-400', 'homepage' => null, 'sig' => '[center][color=red]Dark Retro Style FTW![/color][/center]', 'online' => 5, 'bday' => null],
            ['name' => 'Sonnenblume', 'email' => 'sonne@obb-fanprojekt.local', 'group' => $memberGroup, 'location' => 'Freiburg', 'icq' => null, 'homepage' => null, 'sig' => 'Hallo zusammen! ^^', 'online' => 180, 'bday' => now()->addDays(2)->subYears(26)->toDateString()],
            ['name' => 'TechFreak06', 'email' => 'tech@obb-fanprojekt.local', 'group' => $memberGroup, 'location' => 'Hannover', 'icq' => '277-641-019', 'homepage' => null, 'sig' => 'AMD Athlon 64 • 2 GB DDR RAM • GeForce 7800 GTX 8)', 'online' => 13, 'bday' => null],
            ['name' => 'Mausklick', 'email' => 'maus@obb-fanprojekt.local', 'group' => $memberGroup, 'location' => 'Bremen', 'icq' => null, 'homepage' => null, 'sig' => 'Klick, klack, fertig.', 'online' => 300, 'bday' => null],
            ['name' => 'WebMaster2005', 'email' => 'webmaster@obb-fanprojekt.local', 'group' => $memberGroup, 'location' => 'Nürnberg', 'icq' => '109-443-821', 'homepage' => 'https://php.net', 'sig' => '[i]PHP, MySQL & ein guter Tabellen-Rahmen – mehr braucht es nicht.[/i]', 'online' => 4, 'bday' => null],
            ['name' => 'LANPartyKing', 'email' => 'lan@obb-fanprojekt.local', 'group' => $memberGroup, 'location' => 'Dortmund', 'icq' => '348-909-121', 'homepage' => null, 'sig' => 'CS 1.6 • Warcraft III • Quake III Arena!', 'online' => 240, 'bday' => null],
            ['name' => 'KaffeeJunkie', 'email' => 'kaffee@obb-fanprojekt.local', 'group' => $memberGroup, 'location' => 'Bonn', 'icq' => null, 'homepage' => null, 'sig' => 'Ohne Kaffee kein Post :/', 'online' => 70, 'bday' => null],
            ['name' => 'SmileySammler', 'email' => 'smiley@obb-fanprojekt.local', 'group' => $memberGroup, 'location' => 'Augsburg', 'icq' => null, 'homepage' => null, 'sig' => ':) :D ;) 8) :thumbsup:', 'online' => 500, 'bday' => null],
        ];

        $users = collect(User::all());

        foreach ($userSpecs as $idx => $spec) {
            $u = User::firstOrCreate(
                ['name' => $spec['name']],
                [
                    'user_group_id' => $spec['group']->id,
                    'style_id' => $defaultStyle?->id,
                    'email' => $spec['email'],
                    'password' => Hash::make('password'),
                    'rank_title' => $spec['group']->title,
                    'rank_stars' => $spec['group']->is_team ? 4 : 2,
                    'location' => $spec['location'],
                    'icq' => $spec['icq'],
                    'homepage' => $spec['homepage'],
                    'signature' => $spec['sig'],
                    'birthday' => $spec['bday'],
                    'is_admin' => $spec['group']->id === $adminGroup->id,
                    'is_approved' => true,
                    'last_activity_at' => now()->subMinutes($spec['online']),
                    'last_visit_at' => now()->subHours(rand(3, 48)),
                    'last_location' => $spec['online'] <= 15 ? 'Liest im Forum' : 'In der Foren-Übersicht',
                    'created_at' => now()->subDays(30 + $idx * 17),
                    'updated_at' => now()->subMinutes($spec['online']),
                ]
            );
            $users->push($u);
        }

        $users = User::with('group')->get();
        $admin = $users->firstWhere('name', 'Admin') ?? $users->first();
        $modMax = $users->firstWhere('name', 'ModMax') ?? $admin;
        $smodLisa = $users->firstWhere('name', 'SModLisa') ?? $admin;
        $modTobi = $users->firstWhere('name', 'ModTobi') ?? $admin;

        // Categories & Boards
        $catGeneral = Board::firstOrCreate(['title' => 'Allgemeines', 'is_category' => true], ['sort_order' => 1]);
        $catCommunity = Board::firstOrCreate(
            ['title' => 'Community & Diskussionen', 'is_category' => true],
            ['description' => 'Hier trifft sich die Community rund um Alltag, Technik, Gaming und Off-Topic.', 'sort_order' => 2]
        );
        $catHacks = Board::where('is_category', true)->where('title', 'like', 'Hacks%')->first()
            ?? Board::create(['title' => 'Hacks, Styles & Archiv', 'description' => 'Erweiterungen, eigene Grafiken und ältere Themen.', 'is_category' => true, 'sort_order' => 3]);
        $catHacks->update(['sort_order' => 3]);

        $boardNews = Board::firstOrCreate(['title' => 'News & Ankündigungen', 'parent_id' => $catGeneral->id], ['description' => 'Hier kommen alle Neuigkeiten zum AstraBB 1.0.0 Fan-Projekt rein.', 'sort_order' => 1]);
        $boardIntro = Board::firstOrCreate(['title' => 'Vorstellungen & Begrüßung', 'parent_id' => $catGeneral->id], ['description' => 'Neu im Forum? Stell dich hier kurz der Community vor!', 'sort_order' => 2]);
        $boardHelp = Board::firstOrCreate(['title' => 'Hilfe zur Forensoftware', 'parent_id' => $catGeneral->id], ['description' => 'Fragen zur Bedienung, BBCode, Profilen, Umfragen und Einstellungen.', 'sort_order' => 3]);
        Board::firstOrCreate(['title' => 'BBCode & Smilies', 'parent_id' => $boardHelp->id], ['description' => 'Testbereich & Tipps rund um BBCode', 'sort_order' => 2]);

        $boardGeneral = Board::firstOrCreate(['title' => 'Allgemeine Diskussionen', 'parent_id' => $catCommunity->id], ['description' => 'Alles über Forenkultur, Retro-Web, Internet und Gott & die Welt.', 'sort_order' => 1]);
        $boardTech = Board::firstOrCreate(['title' => 'Technik, Hardware & PC', 'parent_id' => $catCommunity->id], ['description' => 'PC-Konfigurationen, Probleme, Betriebssysteme und Netzwerk.', 'sort_order' => 2]);
        $boardGaming = Board::firstOrCreate(['title' => 'Gaming & Retro-Klassiker', 'parent_id' => $catCommunity->id], ['description' => 'Von LAN-Party-Klassikern bis zu aktuellen Lieblingsspielen.', 'sort_order' => 3]);
        $boardOfftopic = Board::firstOrCreate(['title' => 'Off-Topic & Plauderecke', 'parent_id' => $catCommunity->id], ['description' => 'Smalltalk, Forenspiele, Musik und Serien.', 'sort_order' => 4]);

        $boardStyles = Board::firstOrCreate(['title' => 'Styles & Grafiken', 'parent_id' => $catHacks->id], ['description' => 'Eigene Buttons, Ordner-Icons, Smilies und Farbschemata.', 'sort_order' => 1]);
        $boardDev = Board::firstOrCreate(['title' => 'PHP, Laravel & Bastelstube', 'parent_id' => $catHacks->id], ['description' => 'Code-Schnipsel, Erweiterungen und technische Diskussionen.', 'sort_order' => 2]);

        $replyPool = [
            'Da stimme ich dir zu 100 % zu! Genau das hat die alten Foren damals so besonders gemacht. :)',
            'Interessanter Punkt – ich sehe das ähnlich, auch wenn man heute natürlich zusätzlich Mobile-Support braucht.',
            '[quote]Früher war einfach alles übersichtlicher.[/quote] Absolut! Keine endlosen Algorithmen, sondern einfach echte Themen nach Kategorien sortiert. :thumbsup:',
            'Hat jemand dazu noch einen Link oder Screenshot? Würde mich echt interessieren! :D',
            'Kurzes Update von mir: Habe das eben mal durchprobiert und es läuft wie geschmiert. ;)',
            'Bin seit 2004 in AstraBB-Foren unterwegs gewesen – die orange-graue Tabelle weckt sofort Erinnerungen!',
            'Gute Frage! Meiner Meinung nach gehört eine saubere Suchfunktion und eine ordentliche Zitat-Ansicht einfach dazu.',
            'Danke für den Tipp, hat mir gerade echt weitergeholfen! ^^',
            'Sehe ich genauso. Mit eigenen Icons und Smilies wirkt das Ganze dann nochmal doppelt so authentisch.',
            'Haha, das erinnert mich an die alten LAN-Partys mit Röhrenmonitor und ICQ-Blume im Hintergrund. 8)',
            'Ich nutze gerade den Classic-Blue-Style aus den Einstellungen – sieht auch richtig stark aus!',
            'Kleine Ergänzung: Man kann sogar im ACP eigene CSS-Snippets direkt pro Style hinterlegen.',
        ];

        $createThread = function (
            Board $board,
            User $author,
            string $title,
            string $body,
            array $opts = []
        ) use ($users, $replyPool): Thread {
            $existing = Thread::where('board_id', $board->id)->where('title', $title)->first();
            if ($existing !== null) {
                return $existing;
            }

            $createdAt = now()->subHours($opts['hours_ago'] ?? rand(4, 300));
            $thread = Thread::create([
                'board_id' => $board->id,
                'user_id' => $author->id,
                'title' => $title,
                'icon' => $opts['icon'] ?? null,
                'is_pinned' => (bool) ($opts['pinned'] ?? false),
                'is_announcement' => (bool) ($opts['announcement'] ?? false),
                'is_closed' => (bool) ($opts['closed'] ?? false),
                'views_count' => $opts['views'] ?? rand(18, 640),
                'last_post_at' => $createdAt,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            $firstPost = Post::create([
                'thread_id' => $thread->id,
                'user_id' => $author->id,
                'title' => $title,
                'body' => $body,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            if (! empty($opts['poll'])) {
                $poll = Poll::create([
                    'thread_id' => $thread->id,
                    'question' => $opts['poll']['question'],
                    'is_multiple' => (bool) ($opts['poll']['multiple'] ?? false),
                ]);
                foreach ($opts['poll']['options'] as $i => $optLabel) {
                    PollOption::create([
                        'poll_id' => $poll->id,
                        'label' => $optLabel,
                        'votes_count' => rand(2, 19),
                        'sort_order' => $i + 1,
                    ]);
                }
            }

            $replyCount = (int) ($opts['replies'] ?? 0);
            $lastPost = $firstPost;
            for ($i = 1; $i <= $replyCount; $i++) {
                $replier = $users->random();
                $replyTime = $createdAt->copy()->addMinutes($i * rand(12, 55));
                if ($replyTime->isFuture()) {
                    $replyTime = now()->subMinutes(max(1, ($replyCount - $i + 1) * 3));
                }
                $replyBody = $replyPool[($i + $thread->id) % count($replyPool)];
                if ($i % 7 === 0) {
                    $replyBody = '[quote='.$lastPost->user->name.']'.mb_substr($lastPost->body, 0, 110)."[/quote]\n\n".$replyBody;
                }
                $lastPost = Post::create([
                    'thread_id' => $thread->id,
                    'user_id' => $replier->id,
                    'title' => 'RE: '.$title,
                    'body' => $replyBody,
                    'created_at' => $replyTime,
                    'updated_at' => $replyTime,
                ]);
            }

            // Add Bedankomat thanks to first post on popular threads
            if ($replyCount >= 4) {
                foreach ($users->where('id', '!=', $author->id)->random(min(4, $users->count() - 1)) as $thanker) {
                    PostThank::firstOrCreate(['post_id' => $firstPost->id, 'user_id' => $thanker->id]);
                }
            }

            // Add 1-10 ratings to selected threads
            if (! empty($opts['rated'])) {
                foreach ($users->random(min(5, $users->count())) as $rater) {
                    ThreadRating::updateOrCreate(
                        ['thread_id' => $thread->id, 'user_id' => $rater->id],
                        ['rating' => rand(7, 10)]
                    );
                }
                $thread->recalculateRating();
            }

            $thread->recalculateStats();

            return $thread;
        };

        // 1) Allgemeine Diskussionen — 26 threads (so Board Pagination Page 1 & 2 AND Multi-Page Thread Pagination both show!)
        $createThread($boardGeneral, $admin, 'Forenregeln & Netiquette – bitte vor dem Posten lesen!', "Hallo zusammen,\n\nwillkommen im Diskussionsbereich! Bitte achtet auf einen freundlichen Umgangston, nutzt vor neuen Fragen kurz die Suchfunktion und wählt aussagekräftige Titel. :)", ['announcement' => true, 'views' => 1420, 'replies' => 6, 'hours_ago' => 400, 'rated' => true]);
        $createThread($boardGeneral, $smodLisa, 'Wichtige Infos zu den neuen Foren-Funktionen & Updates', "Hier sammeln wir alle laufenden Updates am AstraBB-Nachbau:\n[list]\n[*]Mobile-Ansicht\n[*]Style-Export & Custom CSS\n[*]Kalender, Portal, Shoutbox & Bedankomat\n[*]Themenbewertung 1–10\n[/list]\nFeedback gerne direkt hier rein! :D", ['pinned' => true, 'icon' => 'info', 'views' => 890, 'replies' => 24, 'hours_ago' => 220, 'rated' => true]);
        $createThread($boardGeneral, $modTobi, 'Aktuelle Fehlerliste & Wunsch-Features (Sammelthread)', 'Falls euch irgendwo noch ein kleiner Bug auffällt oder ihr Ideen habt, einfach hier drunter schreiben!', ['pinned' => true, 'icon' => 'bug', 'views' => 612, 'replies' => 38, 'hours_ago' => 180, 'rated' => true]);

        // Poll threads (highlighted with 📊 + "Umfrage:")
        $createThread($boardGeneral, $users->firstWhere('name', 'Nostalgie99'), 'Nutzt ihr noch klassische Messenger oder nur noch Discord?', 'Mal ehrlich in die Runde gefragt: Wer vermisst noch ICQ-Nummern, MSN-Winks und IRC-Channels? Stimmt gerne oben ab!', [
            'replies' => 19,
            'views' => 485,
            'hours_ago' => 95,
            'rated' => true,
            'poll' => [
                'question' => 'Welchen Messenger nutzt ihr heute am meisten?',
                'options' => ['Discord', 'WhatsApp / Signal', 'Matrix / IRC', 'Ich vermisse ICQ 5.1!'],
            ],
        ]);
        $createThread($boardGeneral, $users->firstWhere('name', 'WebMaster2005'), 'Welche Foren-Hacks durften früher auf keinem AstraBB 1.0.0 fehlen?', 'Auf Foren-Communities gab es ja damals hunderte Hacks – was war euer absoluter Pflicht-Einbau?', [
            'replies' => 16,
            'views' => 372,
            'hours_ago' => 70,
            'poll' => [
                'question' => 'Euer Lieblings-Hack aus der AstraBB-2-Ära?',
                'multiple' => true,
                'options' => ['Portal-Hack', 'Shoutbox', 'Bedankomat', 'User-Map / Locator', 'Guthaben- / Shop-Hack'],
            ],
        ]);

        // Huge multi-page threads (triggers "( 📄 1 2 3 4 ... letzte Seite )")
        $createThread($boardGeneral, $users->firstWhere('name', 'ForenFuchs'), 'Warum klassische Foren 2026 wieder ein Comeback erleben', "Immer mehr Leute sind müde von flüchtigen Chats und Social-Media-Feeds, in denen Wissen nach 2 Stunden unauffindbar verschwindet.\n\nIn einem klassischen Forum findet man Lösungen auch nach 10 Jahren noch sauber strukturiert wieder! Wie seht ihr das?", ['icon' => 'idea', 'replies' => 68, 'views' => 1245, 'hours_ago' => 150, 'rated' => true]);
        $createThread($boardGeneral, $users->firstWhere('name', 'TechFreak06'), 'Zeigt her eure Schreibtische & Retro-Setups!', 'Postet gerne mal Fotos oder Beschreibungen von euren aktuellen (oder damaligen) PC-Ecken. Ich mache den Anfang mit meinem Dual-Monitor-Setup. 8)', ['icon' => 'star', 'replies' => 47, 'views' => 980, 'hours_ago' => 130, 'rated' => true]);
        $createThread($boardGeneral, $users->firstWhere('name', 'Sonnenblume'), 'Wie alt wart ihr bei eurem allerersten eigenen Forum?', 'Bei mir war es 2005 ein kleines Free-Hosting-Board auf Funpic – damals noch stundenlang Templates im ACP gebastelt!', ['icon' => 'question', 'replies' => 28, 'views' => 540, 'hours_ago' => 110]);

        // Additional threads in Allgemeine Diskussionen so page 2 of the board is filled nicely
        $extraGeneralTitles = [
            ['Nostalgie99', 'Erinnerungen an Funpic, Ohost & kostenlose Webspace-Anbieter', 'question', 11, 210],
            ['PixelSchmied', 'Welche Schriftart passt am besten zu Retro-Foren? Tahoma vs. Verdana', 'idea', 9, 184],
            ['DarkKnight', 'Dark-Mode vs. klassisches helles Design – was schont die Augen mehr?', null, 14, 265],
            ['CodeBauer', 'Wie lange dauert es eigentlich, so ein Board in Laravel sauber zu warten?', 'info', 7, 149],
            ['Mausklick', 'Sammelthread: Die lustigsten Foren-Signaturen aus den 2000ern', 'star', 22, 430],
            ['KaffeeJunkie', 'Kaffee, Club-Mate oder Energy beim nächtlichen Basteln?', null, 13, 198],
            ['LANPartyKing', 'Hat noch jemand alte Foren-Backups von 2006 auf der Festplatte?', 'question', 5, 112],
            ['WebMaster2005', 'Tabellen-Layouts damals vs. Tailwind CSS heute – ein Vergleich', 'info', 8, 176],
            ['SmileySammler', 'Welche animierten GIF-Smilies dürfen auf keinen Fall fehlen?', null, 10, 205],
            ['RetroFan', 'Kleiner Erfahrungsbericht nach einer Woche im neuen Board', 'thumb', 6, 132],
            ['ModKathi', 'Feedback zur neuen Mobile-Ansicht auf Smartphone & Tablet', 'info', 4, 98],
            ['ForenFuchs', 'Warum Signaturen und Avatare einer Community erst Charakter geben', null, 9, 164],
            ['TechFreak06', 'Alte Domains & Webarchive: Was aus den großen Supportboards wurde', null, 7, 189],
            ['Sonnenblume', 'Wochenend-Plausch: Was steht bei euch an?', null, 12, 155],
            ['PixelSchmied', 'Suche Inspiration für neue Ordner-Icons (16x16 / 24x24 Pixel)', 'question', 5, 121],
            ['CodeBauer', 'SQLite im Alltag – unterschätzt oder absolut genial für kleine Foren?', 'idea', 8, 174],
            ['DarkKnight', 'Umfrage-Ideen für den nächsten Monat gesucht', null, 3, 74],
            ['Mausklick', 'Geschlossenes Test-Thema (Archiv-Beispiel)', null, 2, 65, true],
        ];
        foreach ($extraGeneralTitles as $idx => $item) {
            $author = $users->firstWhere('name', $item[0]) ?? $admin;
            $createThread(
                $boardGeneral,
                $author,
                $item[1],
                "Hey zusammen,\n\nich wollte zu dem Thema [b]".$item[1].'[/b] mal eure Meinungen hören. Wie handhabt ihr das bzw. was sind eure Erfahrungen dazu? :)',
                [
                    'icon' => $item[2],
                    'replies' => $item[3],
                    'views' => $item[4],
                    'closed' => (bool) ($item[5] ?? false),
                    'hours_ago' => 10 + $idx * 11,
                    'rated' => $idx % 4 === 0,
                ]
            );
        }

        // 2) Other Boards — realistic threads across every category!
        $createThread($boardIntro, $smodLisa, 'Vorstellungsvorlage für neue Mitglieder', 'Schön, dass du da bist! Erzähl gerne kurz, wie du hierher gefunden hast und was deine Hobbys sind. :)', ['pinned' => true, 'replies' => 5, 'views' => 230, 'hours_ago' => 300]);
        $createThread($boardIntro, $users->firstWhere('name', 'PixelSchmied'), 'Moin aus Dresden – PixelSchmied stellt sich vor!', 'Hallo in die Runde, ich bastle leidenschaftlich gerne an Retro-Icons und Foren-Styles. Freue mich auf den Austausch!', ['replies' => 8, 'views' => 145, 'hours_ago' => 64]);
        $createThread($boardIntro, $users->firstWhere('name', 'Sonnenblume'), 'Hallo zusammen aus dem sonnigen Freiburg ^^', 'Bin durch Zufall auf das Projekt gestoßen und direkt hängengeblieben – richtig gemütlich hier!', ['replies' => 6, 'views' => 118, 'hours_ago' => 42]);

        $createThread($boardHelp, $modMax, 'Anleitung: BBCode, Zitate & Bilder richtig einbinden', "Kurze Übersicht der wichtigsten BBCodes:\n[code][b]Fett[/b]\n[i]Kursiv[/i]\n[quote=Name]Zitat[/quote]\n[attach]1[/attach][/code]\nBei Fragen einfach hier antworten!", ['pinned' => true, 'icon' => 'info', 'replies' => 9, 'views' => 340, 'hours_ago' => 250, 'rated' => true]);
        $createThread($boardHelp, $users->firstWhere('name', 'Mausklick'), 'Wie ändere ich mein Farbschema im Forum?', 'Kurze Frage: Kann man das orange Design auch auf blau oder dunkel umstellen?', ['icon' => 'question', 'replies' => 4, 'views' => 92, 'hours_ago' => 30]);

        $createThread($boardTech, $users->firstWhere('name', 'TechFreak06'), 'Kaufberatung: Leiser Mini-PC als Heimserver für Foren & Docker', 'Ich überlege, mir einen stromsparenden Mini-PC fürs Homelab hinzustellen. Welche CPUs lohnen sich aktuell preislich?', ['icon' => 'question', 'replies' => 18, 'views' => 412, 'hours_ago' => 85, 'rated' => true]);
        $createThread($boardTech, $users->firstWhere('name', 'CodeBauer'), 'Backup-Strategien: Wie sichert ihr eure Datenbanken?', 'Cronjob + SQLite-Dump + verschlüsseltes Offsite-Backup – wie löst ihr das?', ['icon' => 'idea', 'replies' => 11, 'views' => 238, 'hours_ago' => 55]);

        $createThread($boardGaming, $users->firstWhere('name', 'LANPartyKing'), 'Eure Top 5 LAN-Party Spiele aller Zeiten?', 'Bei uns liefen immer Counter-Strike 1.6, Warcraft III TFT, Battlefield 1942, TrackMania Nations und Blobby Volley! Was war bei euch Pflicht?', [
            'icon' => 'star',
            'replies' => 32,
            'views' => 695,
            'hours_ago' => 112,
            'rated' => true,
            'poll' => [
                'question' => 'Bester LAN-Party-Klassiker?',
                'options' => ['Counter-Strike 1.6', 'Warcraft III', 'Unreal Tournament / Quake', 'Age of Empires II', 'TrackMania Nations'],
            ],
        ]);
        $createThread($boardGaming, $users->firstWhere('name', 'DarkKnight'), 'Gothic 1 & 2 – immer noch ungeschlagen in Sachen Atmosphäre', 'Kein modernes Open-World-RPG hat mich jemals wieder so gepackt wie das Minental damals. :D', ['replies' => 15, 'views' => 320, 'hours_ago' => 48, 'rated' => true]);

        $createThread($boardOfftopic, $users->firstWhere('name', 'KaffeeJunkie'), 'Was hört ihr gerade für Musik? [Endlos-Thread]', 'Postet einfach den Song oder das Album, das gerade bei euch läuft!', ['replies' => 41, 'views' => 780, 'hours_ago' => 190]);
        $createThread($boardOfftopic, $users->firstWhere('name', 'SmileySammler'), 'Assoziationskette – das klassische Forenspiel', 'Regeln sind bekannt: Immer das erste Wort schreiben, das einem zum vorherigen Beitrag einfällt! Ich starte mit: [b]Tastatur[/b]', ['replies' => 27, 'views' => 490, 'hours_ago' => 76]);

        $createThread($boardStyles, $users->firstWhere('name', 'PixelSchmied'), 'Vorstellung: Tipps für eigene PNG/GIF-Buttons im 2005er Look', 'Wichtig für den echten Look: 1px Rahmen in #666666, oben ein heller 1px Innen-Glanz (#ffffff) und ein dezenter vertikaler Verlauf!', ['icon' => 'idea', 'replies' => 9, 'views' => 215, 'hours_ago' => 52, 'rated' => true]);

        $createThread($boardDev, $users->firstWhere('name', 'WebMaster2005'), 'Laravel 13 + Tailwind CSS v4 für Retro-UI – Erfahrungen', 'Schon witzig: Mit modernen Utility-Klassen lässt sich ein 20 Jahre altes Tabellen-Design sauberer und wartbarer bauen als je zuvor! [code]npm run build[/code]', ['icon' => 'star', 'replies' => 12, 'views' => 289, 'hours_ago' => 36, 'rated' => true]);

        // Shoutbox lively chat
        if (ShoutboxMessage::count() < 6) {
            $shouts = [
                [$users->firstWhere('name', 'PixelSchmied'), 'Bin gerade an neuen Ordner-Icons dran, zeige nachher mal eine Vorschau! :)'],
                [$users->firstWhere('name', 'SModLisa'), 'Cool, bin gespannt! :D'],
                [$users->firstWhere('name', 'TechFreak06'), 'Nabend zusammen! Die neue 1–10 Themenbewertung unten im Thread sieht mega authentisch aus!'],
                [$users->firstWhere('name', 'Nostalgie99'), 'Haha ja, wie damals auf Foren-Communities :thumbsup:'],
                [$modTobi, 'Schaut mal in Allgemeine Diskussionen vorbei, da gibt es auch neue Umfragen ;)'],
            ];
            foreach ($shouts as $i => $s) {
                if ($s[0] !== null) {
                    ShoutboxMessage::create([
                        'user_id' => $s[0]->id,
                        'body' => $s[1],
                        'created_at' => now()->subMinutes(45 - $i * 8),
                        'updated_at' => now()->subMinutes(45 - $i * 8),
                    ]);
                }
            }
        }

        // Calendar events
        $events = [
            ['Community-Retro-Abend im Forum', 'Gemeinsames Plaudern in der Shoutbox und neue Styles testen.', 3],
            ['Style-Wettbewerb Einsendeschluss', 'Bis heute können eigene JSON-Styles im Style-Forum vorgestellt werden.', 11],
            ['Monatliche Wartung & Datenbank-Backup', 'Kurzes geplantes Wartungsfenster (ca. 5 Minuten).', 18],
        ];
        foreach ($events as $ev) {
            CalendarEvent::firstOrCreate(
                ['title' => $ev[0]],
                [
                    'user_id' => $admin->id,
                    'description' => $ev[1],
                    'event_date' => now()->addDays($ev[2])->toDateString(),
                    'is_public' => true,
                ]
            );
        }

        // Extra Private Messages for Admin
        if (PrivateMessage::where('recipient_id', $admin->id)->count() < 3) {
            PrivateMessage::create([
                'sender_id' => $smodLisa->id,
                'recipient_id' => $admin->id,
                'subject' => 'Neuer Style-Vorschlag von PixelSchmied',
                'body' => "Hi Admin,\n\nPixelSchmied hat super Ideen für das neue Icon-Pack. Sollen wir dafür ein eigenes Unterforum einrichten? :)\n\nLG Lisa",
                'is_read' => false,
            ]);
            PrivateMessage::create([
                'sender_id' => $modTobi->id,
                'recipient_id' => $admin->id,
                'subject' => 'Feedback zur Massen-Moderation',
                'body' => "Hey!\n\nDie Checkbox-Massenmoderation in der Themenliste klappt top. Danke fürs Einbauen! :thumbsup:",
                'is_read' => true,
                'read_at' => now()->subHour(),
            ]);
        }

        // Sample open report for ACP testing
        if (PostReport::count() === 0) {
            $samplePost = Post::latest('id')->first();
            if ($samplePost !== null) {
                PostReport::create([
                    'post_id' => $samplePost->id,
                    'user_id' => $users->firstWhere('name', 'ForenFuchs')?->id ?? $modMax->id,
                    'reason' => 'Beispiel-Meldung zum Testen der ACP-Meldeliste.',
                    'status' => 'open',
                ]);
            }
        }

        // Recalculate all board & user counters cleanly
        foreach (Board::all() as $b) {
            $b->recalculateStats();
        }
        foreach (User::all() as $u) {
            $u->update(['posts_count' => $u->posts()->count()]);
        }
    }
}
