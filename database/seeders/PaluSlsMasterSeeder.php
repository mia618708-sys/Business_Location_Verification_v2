<?php

namespace Database\Seeders;

use App\Models\Sls;
use Illuminate\Database\Seeder;

class PaluSlsMasterSeeder extends Seeder
{
    /**
     * Seed all 8 Kecamatans and 46 Kelurahans of Kota Palu (Provinsi 72, Kota 71).
     */
    public function run(): void
    {
        $districts = [
            '010' => [
                'name' => 'PALU BARAT',
                'villages' => [
                    '004' => ['name' => 'UJUNA', 'lat' => -0.8985, 'lng' => 119.8550],
                    '005' => ['name' => 'BARU', 'lat' => -0.8870, 'lng' => 119.8510],
                    '006' => ['name' => 'SIRANINDI', 'lat' => -0.8917, 'lng' => 119.8600],
                    '007' => ['name' => 'KAMONJI', 'lat' => -0.8950, 'lng' => 119.8630],
                    '008' => ['name' => 'BALAROA', 'lat' => -0.9020, 'lng' => 119.8420],
                    '011' => ['name' => 'LERE', 'lat' => -0.8817, 'lng' => 119.8450],
                ],
            ],
            '011' => [
                'name' => 'TATANGA',
                'villages' => [
                    '001' => ['name' => 'DUYU', 'lat' => -0.9150, 'lng' => 119.8450],
                    '002' => ['name' => 'PENGAWU', 'lat' => -0.9180, 'lng' => 119.8550],
                    '003' => ['name' => 'PALUPI', 'lat' => -0.9250, 'lng' => 119.8650],
                    '004' => ['name' => 'TAWANJUKA', 'lat' => -0.9080, 'lng' => 119.8620],
                    '005' => ['name' => 'BOYAAOGE', 'lat' => -0.9050, 'lng' => 119.8680],
                    '006' => ['name' => 'NUNU', 'lat' => -0.9010, 'lng' => 119.8650],
                ],
            ],
            '012' => [
                'name' => 'ULUJADI',
                'villages' => [
                    '001' => ['name' => 'DONGGALA KODI', 'lat' => -0.8950, 'lng' => 119.8350],
                    '002' => ['name' => 'KABONENA', 'lat' => -0.8880, 'lng' => 119.8320],
                    '003' => ['name' => 'SILAE', 'lat' => -0.8750, 'lng' => 119.8380],
                    '004' => ['name' => 'TIPO', 'lat' => -0.8580, 'lng' => 119.8310],
                    '005' => ['name' => 'BULURI', 'lat' => -0.8350, 'lng' => 119.8250],
                    '006' => ['name' => 'WATUSAMPU', 'lat' => -0.8120, 'lng' => 119.8150],
                ],
            ],
            '020' => [
                'name' => 'PALU SELATAN',
                'villages' => [
                    '004' => ['name' => 'BIROBULI SELATAN', 'lat' => -0.9250, 'lng' => 119.8950],
                    '005' => ['name' => 'PETOBO', 'lat' => -0.9380, 'lng' => 119.9120],
                    '007' => ['name' => 'BIROBULI UTARA', 'lat' => -0.9120, 'lng' => 119.8920],
                    '008' => ['name' => 'TATURA UTARA', 'lat' => -0.9080, 'lng' => 119.8820],
                    '009' => ['name' => 'TATURA SELATAN', 'lat' => -0.9190, 'lng' => 119.8850],
                ],
            ],
            '030' => [
                'name' => 'PALU TIMUR',
                'villages' => [
                    '001' => ['name' => 'BESUSU BARAT', 'lat' => -0.8880, 'lng' => 119.8720],
                    '002' => ['name' => 'BESUSU TENGAH', 'lat' => -0.8920, 'lng' => 119.8780],
                    '003' => ['name' => 'BESUSU TIMUR', 'lat' => -0.8950, 'lng' => 119.8850],
                    '004' => ['name' => 'LOLU UTARA', 'lat' => -0.8980, 'lng' => 119.8750],
                    '005' => ['name' => 'LOLU SELATAN', 'lat' => -0.9040, 'lng' => 119.8780],
                ],
            ],
            '031' => [
                'name' => 'MANTIKULORE',
                'villages' => [
                    '001' => ['name' => 'TALISE', 'lat' => -0.8750, 'lng' => 119.8920],
                    '002' => ['name' => 'TANAMODINDI', 'lat' => -0.8950, 'lng' => 119.8950],
                    '003' => ['name' => 'LASOANI', 'lat' => -0.9080, 'lng' => 119.9200],
                    '004' => ['name' => 'KAWATUNA', 'lat' => -0.9250, 'lng' => 119.9350],
                    '005' => ['name' => 'POBOYA', 'lat' => -0.8920, 'lng' => 119.9500],
                    '006' => ['name' => 'TONDO', 'lat' => -0.8520, 'lng' => 119.8950],
                    '007' => ['name' => 'LAYANA INDAH', 'lat' => -0.8350, 'lng' => 119.8850],
                    '008' => ['name' => 'TALISE VALANGGUNI', 'lat' => -0.8820, 'lng' => 119.8980],
                ],
            ],
            '040' => [
                'name' => 'PALU UTARA',
                'villages' => [
                    '001' => ['name' => 'MAMBORO', 'lat' => -0.8120, 'lng' => 119.8750],
                    '002' => ['name' => 'TAIPA', 'lat' => -0.7950, 'lng' => 119.8650],
                    '003' => ['name' => 'KAYUMALUE PAJEKO', 'lat' => -0.7780, 'lng' => 119.8620],
                    '004' => ['name' => 'KAYUMALUE NGAPA', 'lat' => -0.7650, 'lng' => 119.8580],
                    '009' => ['name' => 'MAMBORO BARAT', 'lat' => -0.8150, 'lng' => 119.8680],
                ],
            ],
            '041' => [
                'name' => 'TAWAELI',
                'villages' => [
                    '001' => ['name' => 'PANAU', 'lat' => -0.7480, 'lng' => 119.8550],
                    '002' => ['name' => 'LAMBARA', 'lat' => -0.7350, 'lng' => 119.8620],
                    '003' => ['name' => 'BAIYA', 'lat' => -0.7220, 'lng' => 119.8650],
                    '004' => ['name' => 'PANTOLOAN', 'lat' => -0.7080, 'lng' => 119.8720],
                    '005' => ['name' => 'PANTOLOAN BOYA', 'lat' => -0.6950, 'lng' => 119.8800],
                ],
            ],
        ];

        foreach ($districts as $dCode => $dData) {
            $districtPrefix = '7271'.$dCode;

            foreach ($dData['villages'] as $vCode => $vData) {
                $villagePrefix = $districtPrefix.$vCode;

                // Create Kelurahan Base Record
                Sls::updateOrCreate(
                    ['code' => $villagePrefix],
                    [
                        'province_code' => '72',
                        'province_name' => 'SULAWESI TENGAH',
                        'city_code' => '7271',
                        'city_name' => 'KOTA PALU',
                        'district_code' => $districtPrefix,
                        'district_name' => $dData['name'],
                        'village_code' => $villagePrefix,
                        'village_name' => $vData['name'],
                        'latitude' => $vData['lat'],
                        'longitude' => $vData['lng'],
                        'metadata' => [
                            'structure' => 'PP(72) KK(71) KKK('.$dCode.') DDD('.$vCode.')',
                            'is_village_centroid' => true,
                        ],
                    ]
                );
            }
        }
    }
}
