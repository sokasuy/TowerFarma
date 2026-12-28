<?php

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'idk' => 'M200101'.fake()->unique()->numerify('####'),
            'nik' => '-',
            'nama' => strtoupper(fake()->name()),
            'jeniskelamin' => 'PRIA',
            'alamat' => 'JALAN CONTOH',
            'tanggallahir' => '1990-01-01',
            'tanggalmasuk' => '2020-01-01',
            'nokk' => '-',
            'bpjskesehatan' => false,
            'statusbekerja' => 'AKTIF',
            'periodepenggajian' => 'BULANAN',
            'userid' => 'TEST',
        ];
    }
}
