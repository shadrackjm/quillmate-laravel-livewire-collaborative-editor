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

        $carmen->ownedDocuments()->create(['title' => 'Reading list']);
    }
}
