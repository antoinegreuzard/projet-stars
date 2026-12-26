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

        foreach (self::STARS as [$firstName, $name, $category, $status, $description, $descriptionFr]) {
            $star = $create($contributor, new StarData($firstName, $name, $category, $description, $this->portrait("$firstName $name"), descriptionFr: $descriptionFr));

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
     * @var list<array{string, string, StarCategory, StarStatus, string, string}>
     */
    private const array STARS = [
        ['Nora', 'Valmont', StarCategory::Film, StarStatus::Published, 'Plays detectives who are wrong until the last ten minutes. Her role in "The Night Ferry" took four winters to film, all of them on the same boat.', 'Interprète des détectives qui se trompent jusqu’aux dix dernières minutes. Son rôle dans « Le Bac de nuit » a demandé quatre hivers de tournage, tous sur le même bateau.'],
        ['Idris', 'Okonjo', StarCategory::Music, StarStatus::Published, 'Trumpet player and bandleader. Records every album in one take, in rooms that were never meant for music: a swimming pool, a grain silo, a town hall.', 'Trompettiste et chef d’orchestre. Enregistre chaque album en une seule prise, dans des lieux qui n’ont jamais été prévus pour la musique : une piscine, un silo à grain, une salle des fêtes.'],
        ['Lena', 'Castellan', StarCategory::Sport, StarStatus::Published, 'Fell runner with three wins at the Col des Brumes. Trains at dawn, coaches the village school team in the afternoon.', 'Coureuse de montagne, trois fois victorieuse au Col des Brumes. S’entraîne à l’aube et dirige l’équipe de l’école du village l’après-midi.'],
        ['Hugo', 'Marchetti', StarCategory::Stage, StarStatus::Published, 'Clown, then playwright, then both at once. His one-man "Hamlet" has seventeen characters and a single chair.', 'Clown, puis dramaturge, puis les deux à la fois. Son « Hamlet » en solo compte dix-sept personnages et une seule chaise.'],
        ['Mei', 'Tanaka-Roux', StarCategory::Television, StarStatus::Published, 'Hosts "Second Helping", where strangers cook for each other with whatever is left in the fridge. Nine seasons and one small fire.', 'Présente « Du rab ? », où des inconnus cuisinent les uns pour les autres avec ce qui reste dans le frigo. Neuf saisons et un petit incendie.'],
        ['Oscar', 'Lindqvist', StarCategory::Music, StarStatus::Published, 'Writes songs about ferries, lighthouses and people who miss the last bus. Sold out the Odeon with only a piano.', 'Écrit des chansons sur les ferries, les phares et ceux qui ratent le dernier bus. A rempli l’Odéon avec un simple piano.'],
        ['Amara', 'Diallo', StarCategory::Film, StarStatus::Published, 'Director and actor. Her first feature was shot on a phone during a train strike; her third opened the Lakeside Festival.', 'Réalisatrice et actrice. Son premier long métrage a été tourné au téléphone pendant une grève des trains ; le troisième a ouvert le Festival du Lac.'],
        ['Théo', 'Bellanger', StarCategory::Sport, StarStatus::Published, 'Goalkeeper known for stopping penalties with his left foot. Studies architecture between matches.', 'Gardien de but connu pour arrêter les penaltys du pied gauche. Étudie l’architecture entre deux matchs.'],
        ['Rosa', 'Iglesias', StarCategory::Stage, StarStatus::Published, 'Flamenco dancer who also builds her own stages, because no floor ever sounded right.', 'Danseuse de flamenco qui construit aussi ses propres scènes, car aucun plancher ne sonnait juste.'],
        ['Jonas', 'Weber', StarCategory::Television, StarStatus::Published, 'The weather presenter who became a comedian by forecasting the wrong country for a week.', 'Le présentateur météo devenu humoriste après avoir annoncé pendant une semaine le temps d’un autre pays.'],
        ['Salomé', 'Durand', StarCategory::Music, StarStatus::Published, 'Cellist and producer. Samples the sounds of workshops, markets and lifts into slow, bright electronic music.', 'Violoncelliste et productrice. Transforme les bruits d’ateliers, de marchés et d’ascenseurs en une musique électronique lente et lumineuse.'],
        ['Kofi', 'Mensah', StarCategory::Film, StarStatus::Published, 'Stunt performer turned leading man. Still does his own falls, and rates them out of ten.', 'Cascadeur devenu tête d’affiche. Fait toujours ses propres chutes, et les note sur dix.'],
        ['Ines', 'Carvalho', StarCategory::Sport, StarStatus::Published, 'Open-water swimmer. Crossed the strait at night to avoid the ferries and arrived in time for breakfast.', 'Nageuse en eau libre. A traversé le détroit de nuit pour éviter les ferries, et est arrivée à l’heure du petit déjeuner.'],
        ['Victor', 'Aubanel', StarCategory::Other, StarStatus::Published, 'Illusionist who explains every trick once the show is over. Nobody has managed to repeat one.', 'Illusionniste qui explique chaque tour une fois le spectacle terminé. Personne n’a encore réussi à en refaire un.'],
        ['Antoine', 'Greuzard', StarCategory::Other, StarStatus::Published, 'Lead PHP developer in Lyon, and the author of this site. Audits migrations, maintains business applications and develops with Symfony and Laravel.', 'Lead Developer PHP à Lyon, à l’origine de ce site. Audits de migration, maintenance d’applications métier et développement avec Symfony et Laravel.'],
        ['Priya', 'Raman', StarCategory::Stage, StarStatus::InReview, 'Opera singer who performs in railway stations between two seasons. Arrivals are her favourite audience.', 'Chanteuse d’opéra qui se produit dans les gares entre deux saisons. Les arrivées sont son public préféré.'],
        ['Emil', 'Novak', StarCategory::Film, StarStatus::InReview, 'Composer of forty film scores, thirty-eight of them written on trains.', 'Compositeur de quarante musiques de film, dont trente-huit écrites dans le train.'],
        ['Clara', 'Fontaine', StarCategory::Television, StarStatus::Draft, 'Documentary maker who spent a year following one mail van.', 'Documentariste qui a suivi pendant un an une camionnette de la poste.'],
    ];
}
