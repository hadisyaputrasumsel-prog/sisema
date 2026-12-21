<?php

namespace Database\Seeders;

use App\Models\Dosen;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Data awal. GANTI kata sandi akun admin & kaprodi setelah instalasi.
     */
    public function run(): void
    {
        $prodis = [
            'Manajemen (S1)' => 'Fakultas Manajemen',
            'Magister Manajemen (S2)' => 'Fakultas Manajemen',
            'Ilmu Komputer (S1)' => 'Fakultas Ilmu Komputer',
            'Ilmu Komunikasi (S1)' => 'Fakultas Ilmu Komunikasi',
            'Agribisnis (S1)' => 'Fakultas Pertanian',
            'Ilmu Perikanan (S1)' => 'Fakultas Pertanian',
        ];

        foreach ($prodis as $nama => $fakultas) {
            Prodi::updateOrCreate(['nama' => $nama], ['fakultas' => $fakultas]);
        }

        $prodiMap = Prodi::pluck('id', 'nama');
        $ilkom = $prodiMap['Ilmu Komputer (S1)'];

        $dosens = [
            ['Yudha Pratomo Mahyuddin, M.Sc., Ph.D', '3752757658130162', 'Ilmu Komputer (S1)'],
            ['Rabin Ibnu Zainal, SE, M.Sc, Ph.D', '4247755656130133', 'Manajemen (S1)'],
            ['Dr. Riri Hanifa, S.E., M.M', '3855762663230242', 'Manajemen (S1)'],
            ['Dr. Denyus Mardony, S.T., M.Si', '8645755656137092', 'Manajemen (S1)'],
            ['Firmansyah, S.E., M.Si', '9643744645130092', 'Manajemen (S1)'],
            ['Anton Kurniawan, S.SI., M.Si.', '4450763664130202', 'Manajemen (S1)'],
            ['Grace Twenty Agustine, S.T., M.M.', '1152766667230313', 'Manajemen (S1)'],
            ['Noprian, S.E., M.M.', '6442748649130163', 'Manajemen (S1)'],
            ['Rikkie Dekas, S.E., M.M.', '9436757658210102', 'Manajemen (S1)'],
            ['Santi Oktavianti, S.Pd., M.M.', '0361757658230143', 'Manajemen (S1)'],
            ['Drs. Saudi Berlian, M.Si', '1142740641130133', 'Manajemen (S1)'],
            ['Dormauli Justina, SE., M.Si', '7144757658230173', 'Manajemen (S1)'],
            ['Teuku Muhammad Haqiqi, S.E, M.M.', '2949770671130322', 'Manajemen (S1)'],
            ['Vanesha Rahmania, S.E., M.Si.', '6549771672230263', 'Manajemen (S1)'],
            ['Anton Trianto, S.E., M.Si.', '2555757658130102', 'Manajemen (S1)'],
            ['Muhammad Iqbal, S.E., M.M.', '6249757658130163', 'Manajemen (S1)'],
            ['Agus Srimudin, S.Pd.I., M.I.Kom', '1133758659131193', 'Ilmu Komunikasi (S1)'],
            ['Intan Putri, S.I.Kom., M.I.Kom', '2442770671230342', 'Ilmu Komunikasi (S1)'],
            ['Riko Fardiansyah, S.I.Kom., M.I.Kom', '6062760661130153', 'Ilmu Komunikasi (S1)'],
            ['Feiza Salsabila Deka, S.I.Kom., M.I.Kom', '2537776677230182', 'Ilmu Komunikasi (S1)'],
            ['Annisa Ghina Istighfarany, M.I.Kom', '9760778679230122', 'Ilmu Komunikasi (S1)'],
            ['Dr. M. Taufik Roseno, M.Kom', '5655755656130162', 'Ilmu Komputer (S1)'],
            ['Diah Triesia, S.Kom., M.Kom', '1240768669230333', 'Ilmu Komputer (S1)'],
            ['Ruswa Dwipa, S.Kom., M.M', '0947752653131102', 'Ilmu Komputer (S1)'],
            ['Serly Oktarina, S.Kom., M.Kom', '7347768669230343', 'Ilmu Komputer (S1)'],
            ['Ubaidillah, M.Kom', '9559752653130093', 'Ilmu Komputer (S1)'],
            ['Dr. Hadi Syaputra, S.Kom., M.Kom', '7363761662130133', 'Ilmu Komputer (S1)'],
            ['DR. Ir. Elmeizy Arafah, M.S.', '9855747648230082', 'Agribisnis (S1)'],
            ['Yuwinti Nearti, S.P., M.Si', '4446756657300072', 'Agribisnis (S1)'],
            ['Budi Fachrudin, S.P., M.Si', '1843757658130132', 'Agribisnis (S1)'],
            ['Nirmala Jayanti, S.P., M.Si', '7258762663231153', 'Agribisnis (S1)'],
            ['Doris Saputra, S.P., M.Si', '8233773674130303', 'Agribisnis (S1)'],
            ['Ismail, S.P., M.Si', '8735750651130172', 'Agribisnis (S1)'],
            ['Rizki Eka Puteri, S.Pt., M.Si', '0740769670230332', 'Ilmu Perikanan (S1)'],
            ['Guttifera, S.Pi., M.Si', '6760770671230282', 'Ilmu Perikanan (S1)'],
            ['Donny Prariska, S.Pi., M.Si', '0743768669130312', 'Ilmu Perikanan (S1)'],
            ['Rani Ria Rizki, S.Pi., M.Si', '2947773674230302', 'Ilmu Perikanan (S1)'],
            ['The Best Akbar Esa Putra, S.Pi., M.Si', '2035776677130243', 'Ilmu Perikanan (S1)'],
        ];

        foreach ($dosens as [$nama, $nuptk, $prodiNama]) {
            Dosen::updateOrCreate(
                ['nama' => $nama],
                ['nidn' => $nuptk, 'prodi_id' => $prodiMap[$prodiNama]]
            );
        }

        $adminPass = env('SIPSEM_ADMIN_PASSWORD') ?: Str::random(16);
        $superadminPass = env('SIPSEM_SUPERADMIN_PASSWORD') ?: $adminPass;
        $kaprodiPass = env('SIPSEM_KAPRODI_PASSWORD') ?: Str::random(16);

        User::firstOrCreate(['email' => 'superadmin@uss.ac.id'], [
            'name' => 'Superadmin', 'role' => 'superadmin', 'password' => $superadminPass,
        ])->forceFill(['email_verified_at' => now()])->save();

        User::firstOrCreate(['email' => 'admin@uss.ac.id'], [
            'name' => 'Heru', 'role' => 'admin', 'password' => $adminPass,
        ])->forceFill(['email_verified_at' => now()])->save();

        $kaprodis = [
            ['kaprodi@uss.ac.id', 'Serly Oktarina, S.Kom., M.Kom', 'Ilmu Komputer (S1)', '7347768669230343'],
            ['kaprodi.agribisnis@uss.ac.id', 'Yuwinti Nearti, S.P., M.Si', 'Agribisnis (S1)', '4446756657300072'],
            ['kaprodi.komunikasi@uss.ac.id', 'Feiza Salsabila Deka, S.I.Kom., M.I.Kom', 'Ilmu Komunikasi (S1)', '2537776677230182'],
            ['kaprodi.perikanan@uss.ac.id', 'Donny Prariska, S.Pi., M.Si', 'Ilmu Perikanan (S1)', '0743768669130312'],
            ['kaprodi.manajemen@uss.ac.id', 'Santi Oktavianti, S.Pd., M.M.', 'Manajemen (S1)', '0361757658230143'],
            ['kaprodi.mm@uss.ac.id', 'Dr. Riri Hanifa, S.E., M.M', 'Magister Manajemen (S2)', '3855762663230242'],
        ];

        foreach ($kaprodis as [$email, $nama, $prodiNama, $nuptk]) {
            User::firstOrCreate(['email' => $email], [
                'name' => $nama,
                'role' => 'kaprodi',
                'prodi_id' => $prodiMap[$prodiNama],
                'nidn' => $nuptk,
                'password' => $kaprodiPass,
            ])->forceFill(['email_verified_at' => now()])->save();
        }
    }
}
