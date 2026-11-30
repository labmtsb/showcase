<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SiswaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        $faker = fake('id_ID');

        for ($i = 0; $i < 30; $i++) {
            User::create([
                'name'     => $faker->name(),
                'email'    => $faker->unique()->safeEmail(),
                'username' => $faker->unique()->userName(),
                'nis'      => $faker->unique()->numerify('###############'),
                'role'     => 'user',
                'password' => Hash::make('123456'),
            ]);
        }
    }
}
