<?php

namespace Database\Seeders;

use App\Actions\Stars\ChangeStarStatus;
use App\Actions\Stars\CreateStar;
use App\Data\StarData;
use App\Enums\StarCategory;
use App\Enums\StarStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo content: two accounts, a set of fictional stars and the author of the project. The password is public, so never on a real site.
     */
    public function run(CreateStar $create, ChangeStarStatus $changeStatus): void
    {
        if (app()->isProduction() && ! config()->boolean('demo.enabled')) {
            throw new RuntimeException('The demo content is not for production.');
        }

        $editor = $this->user('Camille Editor', config()->string('demo.accounts.editor'), editor: true);
        $contributor = $this->user('Sacha Contributor', config()->string('demo.accounts.contributor'));

        foreach (self::STARS as [$firstName, $name, $category, $status, $description]) {
            $star = $create($contributor, new StarData($firstName, $name, $category, $description, $this->portrait("$firstName $name")));

            $changeStatus($contributor, $star, StarStatus::InReview);

            if ($status === StarStatus::Published) {
                $changeStatus($editor, $star, StarStatus::Published);
            }

            if ($status === StarStatus::Draft) {
                $changeStatus($editor, $star, StarStatus::Draft, self::COMMENT);
            }
        }
    }

    /**
     * Portraits go through the same action as an upload. A star without a file keeps the drawn poster.
     */
    private function portrait(string $fullName): ?UploadedFile
    {
        foreach (['webp', 'jpg'] as $extension) {
            $path = database_path('seeders/portraits/'.Str::slug($fullName).".$extension");

            if (is_file($path)) {
                return new UploadedFile($path, basename($path), test: true);
            }
        }

        return null;
    }

    private function user(string $name, string $email, bool $editor = false): User
    {
        // Built without Faker, which is not installed on the demo server.
        $user = new User(['name' => $name, 'email' => $email, 'password' => config()->string('demo.password')]);
        $user->email_verified_at = now();
        $user->role = $editor ? UserRole::Editor : UserRole::Contributor;
        $user->save();

        return $user;
    }

    private const string COMMENT = 'Lovely idea. Could you add the name of the documentary and the year it came out?';

    /**
     * @var list<array{string, string, StarCategory, StarStatus, string}>
     */
    private const array STARS = [
        ['Nora', 'Valmont', StarCategory::Film, StarStatus::Published, 'Plays detectives who are wrong until the last ten minutes. Her role in "The Night Ferry" took four winters to film, all of them on the same boat.'],
        ['Idris', 'Okonjo', StarCategory::Music, StarStatus::Published, 'Trumpet player and bandleader. Records every album in one take, in rooms that were never meant for music: a swimming pool, a grain silo, a town hall.'],
        ['Lena', 'Castellan', StarCategory::Sport, StarStatus::Published, 'Fell runner with three wins at the Col des Brumes. Trains at dawn, coaches the village school team in the afternoon.'],
        ['Hugo', 'Marchetti', StarCategory::Stage, StarStatus::Published, 'Clown, then playwright, then both at once. His one-man "Hamlet" has seventeen characters and a single chair.'],
        ['Mei', 'Tanaka-Roux', StarCategory::Television, StarStatus::Published, 'Hosts "Second Helping", where strangers cook for each other with whatever is left in the fridge. Nine seasons and one small fire.'],
        ['Oscar', 'Lindqvist', StarCategory::Music, StarStatus::Published, 'Writes songs about ferries, lighthouses and people who miss the last bus. Sold out the Odeon with only a piano.'],
        ['Amara', 'Diallo', StarCategory::Film, StarStatus::Published, 'Director and actor. Her first feature was shot on a phone during a train strike; her third opened the Lakeside Festival.'],
        ['Théo', 'Bellanger', StarCategory::Sport, StarStatus::Published, 'Goalkeeper known for stopping penalties with his left foot. Studies architecture between matches.'],
        ['Rosa', 'Iglesias', StarCategory::Stage, StarStatus::Published, 'Flamenco dancer who also builds her own stages, because no floor ever sounded right.'],
        ['Jonas', 'Weber', StarCategory::Television, StarStatus::Published, 'The weather presenter who became a comedian by forecasting the wrong country for a week.'],
        ['Salomé', 'Durand', StarCategory::Music, StarStatus::Published, 'Cellist and producer. Samples the sounds of workshops, markets and lifts into slow, bright electronic music.'],
        ['Kofi', 'Mensah', StarCategory::Film, StarStatus::Published, 'Stunt performer turned leading man. Still does his own falls, and rates them out of ten.'],
        ['Ines', 'Carvalho', StarCategory::Sport, StarStatus::Published, 'Open-water swimmer. Crossed the strait at night to avoid the ferries and arrived in time for breakfast.'],
        ['Victor', 'Aubanel', StarCategory::Other, StarStatus::Published, 'Illusionist who explains every trick once the show is over. Nobody has managed to repeat one.'],
        ['Antoine', 'Greuzard', StarCategory::Other, StarStatus::Published, 'Lead PHP developer in Lyon, and the author of this site. Audits migrations, maintains business applications and develops with Symfony and Laravel.'],
        ['Priya', 'Raman', StarCategory::Stage, StarStatus::InReview, 'Opera singer who performs in railway stations between two seasons. Arrivals are her favourite audience.'],
        ['Emil', 'Novak', StarCategory::Film, StarStatus::InReview, 'Composer of forty film scores, thirty-eight of them written on trains.'],
        ['Clara', 'Fontaine', StarCategory::Television, StarStatus::Draft, 'Documentary maker who spent a year following one mail van.'],
    ];
}
