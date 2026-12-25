<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\SaveWord;
use Illuminate\Database\Seeder;

/** Demo account. Safe to run again: it only adds what is missing and never deletes. */
class DemoSeeder extends Seeder
{
    /** language, word, article, plural, translation, description, tag, days ago, sentences */
    private const WORDS = [
        ['en', 'achieve', null, null, 'достигать', 'To reach a goal after hard work.', 'Work', 21, [['You can achieve a lot in one year.', 'За один год можно многого достичь.']]],
        ['en', 'borrow', null, null, 'брать взаймы', 'To take something and give it back later.', 'Daily life', 2, [['Can I borrow your pen?', 'Можно взять твою ручку?'], ['We borrow two books from the library.', 'Мы берём две книги в библиотеке.']]],
        ['en', 'deadline', null, 'deadlines', 'крайний срок', 'The last moment to finish something.', 'Work', 16, [['The deadline for this report is Friday.', 'Крайний срок сдачи отчёта — пятница.']]],
        ['en', 'delay', null, 'delays', 'задержка', 'When something happens later than planned.', 'Travel', 1, [['The train has a delay of twenty minutes.', 'Поезд опаздывает на двадцать минут.']]],
        ['en', 'improve', null, null, 'улучшать', 'To make something better.', 'Study', 9, [['I want to improve my English this year.', 'Я хочу улучшить свой английский в этом году.']]],
        ['en', 'neighbour', null, 'neighbours', 'сосед', 'A person who lives next to you.', 'Home', 14, [['Our neighbour has a big dog.', 'У нашего соседа большая собака.']]],
        ['en', 'reliable', null, null, 'надёжный', 'Someone or something you can trust.', 'Work', 6, [['She is a reliable colleague.', 'Она надёжная коллега.']]],
        ['en', 'receipt', null, 'receipts', 'чек', 'A paper that shows what you paid.', 'Daily life', 4, [['Keep the receipt for the new lamp.', 'Сохрани чек на новую лампу.']]],
        ['en', 'healthy', null, null, 'здоровый, полезный', 'Good for your body.', 'Health', 11, [['A healthy breakfast gives you energy.', 'Полезный завтрак даёт энергию.']]],
        ['en', 'luggage', null, null, 'багаж', 'The bags you take on a trip.', 'Travel', 12, [['My luggage is still in Rome.', 'Мой багаж всё ещё в Риме.']]],
        ['nl', 'afspraak', 'de', 'afspraken', 'встреча, запись', 'An agreed time to meet someone, for example a doctor, a colleague or a friend.', 'Health', 0, [['Ik heb morgen een afspraak bij de tandarts.', 'Завтра у меня запись к стоматологу.'], ['Kunnen we een afspraak maken?', 'Можем договориться о встрече?']]],
        ['nl', 'beschikbaar', null, null, 'доступный, свободный', 'Free to use, or free to meet.', 'Work', 12, [['Bent u morgen beschikbaar?', 'Вы завтра свободны?']]],
        ['nl', 'fiets', 'de', 'fietsen', 'велосипед', 'A vehicle with two wheels that you move with your feet.', 'Travel', 22, [['Mijn fiets staat voor het station.', 'Мой велосипед стоит перед вокзалом.']]],
        ['nl', 'gezellig', null, null, 'уютный, приятный', 'Nice and friendly: a room, an evening or a person.', 'Home', 4, [['Het was gisteren heel gezellig.', 'Вчера было очень приятно.']]],
        ['nl', 'huis', 'het', 'huizen', 'дом', 'A building where people live.', 'Home', 23, [['Het huis heeft een kleine tuin.', 'У дома маленький сад.']]],
        ['nl', 'vergadering', 'de', 'vergaderingen', 'совещание', 'A planned meeting where people discuss work.', 'Work', 3, [['De vergadering begint om tien uur.', 'Совещание начинается в десять часов.']]],
        ['nl', 'verhuizen', null, null, 'переезжать', 'To go and live in another house.', 'Home', 19, [['Wij verhuizen in mei naar Utrecht.', 'В мае мы переезжаем в Утрехт.']]],
        ['nl', 'boek', 'het', 'boeken', 'книга', 'Pages with a story or information.', 'Study', 8, [['Dit boek is erg spannend.', 'Эта книга очень увлекательная.']]],
        ['nl', 'ziekenhuis', 'het', 'ziekenhuizen', 'больница', 'A place where doctors help sick people.', 'Health', 10, [['Het ziekenhuis ligt naast het park.', 'Больница находится рядом с парком.']]],
        ['nl', 'boodschappen', null, null, 'покупки, продукты', 'Food and other things you buy for your home.', 'Daily life', 5, [['Ik doe elke zaterdag boodschappen.', 'Я хожу за продуктами каждую субботу.']]],
    ];

    /** language => text */
    private const NOTES = [
        'nl' => "De trein heeft vertraging.\nIk ben mijn sleutel kwijt.\nWe zoeken een rustige buurt.\nWij huren een appartement in Utrecht.",
        'en' => "She suddenly stopped talking.\nCan you lend me your umbrella?\nThe meeting was cancelled at the last moment.",
    ];

    public function run(SaveWord $save): void
    {
        $user = User::firstOrCreate(
            ['email' => 'demo@example.com'],
            ['name' => 'Demo', 'password' => 'password'],
        );

        if ($user->wasRecentlyCreated) {
            $user->addDefaultTags();
        }

        foreach (self::WORDS as [$language, $word, $article, $plural, $translation, $description, $tagName, $daysAgo, $sentences]) {
            if ($user->words()->sameAs($language, $word)->exists()) {
                continue;
            }

            $tag = $user->tags()->whereRaw('lower(name) = lower(?)', [$tagName])->first()
                ?? $user->tags()->create(['name' => $tagName]);

            $save->create($user, [
                ...compact('language', 'word', 'article', 'plural', 'translation', 'description'),
                'tags' => [$tag->id],
                'sentences' => array_map(fn (array $pair) => ['text' => $pair[0], 'translation' => $pair[1]], $sentences),
            ])->forceFill(['created_at' => now()->subDays($daysAgo)])->save();
        }

        foreach (self::NOTES as $language => $body) {
            $user->notes()->firstOrCreate(['body' => $body], ['language' => $language]);
        }
    }
}
