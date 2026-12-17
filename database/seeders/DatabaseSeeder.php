<?php
 
namespace Database\Seeders;
 
use Illuminate\Database\Seeder;
 
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CollegeSeeder::class,
            FacultyUnitSeeder::class,
            ProgramSeeder::class,

            GSSeeder::class,

            LocationSeeder::class,
        ]);
    }
}
 