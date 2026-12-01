<?php

namespace Database\Factories;

use App\Models\Pengguna;
use App\Models\TemanBermain;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TemanBermain>
 */
class TemanBermainFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $pemilik = Pengguna::create([
            'kode_user' => Pengguna::buatKodeUserUnik(),
            'nama_depan' => fake()->firstName(),
            'nama_balakang' => fake()->lastName(),
            'email' => fake()->uuid().'@example.com',
            'nowa' => '08'.fake()->numerify('##########'),
            'password' => bcrypt('password'),
            'status' => 'aktif',
        ]);

        $teman = Pengguna::create([
            'kode_user' => Pengguna::buatKodeUserUnik(),
            'nama_depan' => fake()->firstName(),
            'nama_balakang' => fake()->lastName(),
            'email' => fake()->uuid().'@example.com',
            'nowa' => '08'.fake()->numerify('##########'),
            'password' => bcrypt('password'),
            'status' => 'aktif',
        ]);

        return [
            'id_pengguna' => (string) $pemilik->id,
            'id_teman' => (string) $teman->id,
            'kode_user' => $teman->kode_user,
            'kode_booking' => 'BKG-CONTOH',
        ];
    }
}
