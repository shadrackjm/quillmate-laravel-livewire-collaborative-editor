<?php

namespace Database\Seeders;

use App\Enums\DocumentRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database: three teammates and a few documents (every password is "password").
     */
    public function run(): void
    {
        $alice = User::factory()->create(['name' => 'Alice Carter', 'email' => 'alice@quillmate.test']);
        $ben = User::factory()->create(['name' => 'Ben Brooks', 'email' => 'ben@quillmate.test']);
        $carmen = User::factory()->create(['name' => 'Carmen Diaz', 'email' => 'carmen@quillmate.test']);

        $launch = $alice->ownedDocuments()->create(['title' => 'Product launch plan']);
        $launch->members()->attach($ben, ['role' => DocumentRole::Editor]);
        $launch->members()->attach($carmen, ['role' => DocumentRole::Viewer]);

        $offsite = $alice->ownedDocuments()->create(['title' => 'Team offsite agenda']);
        $offsite->members()->attach($ben, ['role' => DocumentRole::Editor]);

        $notes = $ben->ownedDocuments()->create(['title' => 'Weekly notes']);
        $notes->members()->attach($alice, ['role' => DocumentRole::Editor]);

        $reading = $carmen->ownedDocuments()->create(['title' => 'Reading list']);

        // starter text: each file holds one Yjs update (base64), made with the same editor schema
        foreach ([$launch, $offsite, $notes, $reading] as $document) {
            $file = database_path('seeders/documents/'.str($document->title)->slug());
            $document->updates()->create(['payload' => trim(file_get_contents("{$file}.yjs"))]);
            $document->update(['content_text' => trim(file_get_contents("{$file}.txt"))]);
        }
    }
}
