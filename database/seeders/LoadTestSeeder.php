<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Garant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class LoadTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seedRoleUsers();

        $contractTypeId = (int) DB::table('contract_types')->where('est_actif', true)->value('id');
        abort_if($contractTypeId === 0, 500, 'Aucun type de contrat actif disponible.');

        $accueilIds = User::role(UserRole::Accueil->value)
            ->where('email', 'like', 'charge.accueil.%@example.test')
            ->pluck('id')
            ->all();
        $visiteIds = User::role(UserRole::Visite->value)
            ->where('email', 'like', 'charge.visite.%@example.test')
            ->pluck('id')
            ->all();

        abort_if($accueilIds === [] || $visiteIds === [], 500, 'Les agents de charge n’ont pas pu être créés.');

        $statuts = ['brouillon', 'incomplet', 'soumis', 'valide', 'retrait_fait', 'livre', 'cloture', 'refuse'];
        $now = now();

        $this->command->info('Création de 5 000 dossiers de test...');

        for ($start = 1; $start <= 5000; $start += 500) {
            $clientRows = [];
            $garantRows = [];
            $motoRows = [];

            for ($index = $start; $index < $start + 500; $index++) {
                $numero = str_pad((string) $index, 5, '0', STR_PAD_LEFT);
                $cip = 'LOAD-CIP-'.$numero;
                $birthDate = sprintf('%04d-%02d-%02d', 1965 + ($index % 38), (($index % 12) + 1), (($index % 28) + 1));

                $clientRows[] = [
                    'nom' => 'CHARGE-'.$numero,
                    'prenom' => 'Client',
                    'date_naissance' => $birthDate,
                    'telephone' => '+229 01 '.sprintf('%08d', $index % 100000000),
                    'adresse' => 'Avenue de charge '.$numero.', Cotonou',
                    'numero_droit_taxi' => 'DT'.$numero,
                    'cip' => Crypt::encryptString($cip),
                    'cip_hash' => hash_hmac('sha256', mb_strtoupper(trim($cip)), (string) config('app.key')),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $garantRows[] = [
                    'nom' => 'GARANT-'.$numero,
                    'prenom' => 'Charge',
                    'date_naissance' => $birthDate,
                    'telephone' => '+229 01 '.sprintf('%08d', ($index + 10000000) % 100000000),
                    'adresse' => 'Résidence garant '.$numero.', Cotonou',
                    'lieu_travail' => 'Administration test',
                    'meme_adresse_client' => 0,
                    'lien_avec_client' => 'Frère',
                    'profession' => 'Commerçant',
                    'cip' => Crypt::encryptString('LOAD-GAR-CIP-'.$numero),
                    'cip_hash' => Garant::hashCip('LOAD-GAR-CIP-'.$numero),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $motoRows[] = [
                    'modele' => 'Thermiq Charge '.$numero,
                    'immatriculation' => sprintf('LT%sRB', str_pad((string) $index, 6, '0', STR_PAD_LEFT)),
                    'numero_chassis' => 'LOAD-CHASSIS-'.$numero,
                    'etat_acquisition' => 'ancien_proprietaire',
                    'carte_grise_ancien_proprietaire' => 1,
                    'nom_ancien_proprietaire' => 'Ancien propriétaire '.$numero,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::transaction(function () use (
                $clientRows,
                $garantRows,
                $motoRows,
                $start,
                $statuts,
                $contractTypeId,
                $accueilIds,
                $visiteIds,
                $now,
            ): void {
                DB::table('clients')->insert($clientRows);

                $clientIds = DB::table('clients')
                    ->where('nom', 'like', 'CHARGE-%')
                    ->orderByDesc('id')
                    ->limit(500)
                    ->pluck('id')
                    ->reverse()
                    ->values()
                    ->all();

                foreach ($garantRows as $offset => &$garantRow) {
                    $garantRow['client_id'] = $clientIds[$offset];
                }
                unset($garantRow);

                foreach ($motoRows as $offset => &$motoRow) {
                    $motoRow['client_id'] = $clientIds[$offset];
                }
                unset($motoRow);

                DB::table('garants')->insert($garantRows);
                DB::table('motos_thermiq')->insert($motoRows);

                $garantIds = DB::table('garants')
                    ->whereIn('client_id', $clientIds)
                    ->orderBy('id')
                    ->pluck('id')
                    ->all();
                $motoIds = DB::table('motos_thermiq')
                    ->whereIn('client_id', $clientIds)
                    ->orderBy('id')
                    ->pluck('id')
                    ->all();

                $dossierRows = [];
                foreach ($clientIds as $offset => $clientId) {
                    $index = $start + $offset;
                    $numero = str_pad((string) $index, 5, '0', STR_PAD_LEFT);
                    $statut = $statuts[($index - 1) % count($statuts)];
                    $visiteAgentId = in_array($statut, ['brouillon', 'soumis', 'valide', 'retrait_fait', 'livre', 'cloture'], true)
                        ? $visiteIds[($index - 1) % count($visiteIds)]
                        : null;

                    $dossierRows[] = [
                        'numero' => 'LOAD-2026-'.$numero,
                        'client_id' => $clientId,
                        'garant_id' => $garantIds[$offset],
                        'moto_thermiq_id' => $motoIds[$offset],
                        'contract_type_id' => $contractTypeId,
                        'acompte' => ($index % 5) * 10000,
                        'possede_moto_thermiq' => 1,
                        'a_droit_taxi' => 1,
                        'statut' => $statut,
                        'version' => 1,
                        'soumis_at' => in_array($statut, ['brouillon', 'incomplet'], true) ? null : $now,
                        'agent_id' => $accueilIds[($index - 1) % count($accueilIds)],
                        'visite_agent_id' => $visiteAgentId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                DB::table('dossiers')->insert($dossierRows);
            });

            $this->command->info('Lot '.$start.'-'.($start + 499).' créé.');
        }

        $this->seedElectricMotorcycles();
    }

    private function seedRoleUsers(): void
    {
        $password = Hash::make('LoadTest2026!');
        $roles = [
            UserRole::Accueil,
            UserRole::Visite,
            UserRole::Validation,
            UserRole::Retrait,
            UserRole::Livraison,
            UserRole::Secretariat,
        ];

        foreach ($roles as $role) {
            for ($index = 1; $index <= 10; $index++) {
                $email = sprintf('charge.%s.%02d@example.test', $role->value, $index);
                $user = User::firstOrCreate(
                    ['email' => $email],
                    [
                        'name' => 'Charge '.$role->label().' '.$index,
                        'nom' => 'Charge',
                        'prenom' => $role->label(),
                        'telephone' => '+229 01 '.sprintf('%08d', 90000000 + $index),
                        'email_verified_at' => now(),
                        'password' => $password,
                        'is_active' => true,
                        'must_change_password' => false,
                    ],
                );
                $user->syncRoles([$role->value]);
            }
        }
    }

    private function seedElectricMotorcycles(): void
    {
        $now = now();
        $rows = [];

        for ($index = 1; $index <= 500; $index++) {
            $numero = str_pad((string) $index, 4, '0', STR_PAD_LEFT);
            $rows[] = [
                'marque' => 'SPIRO',
                'modele' => 'SPIRO Load '.$numero,
                'numero_chassis' => 'LOAD-EL-CHASSIS-'.$numero,
                'numero_moteur' => 'LOAD-EL-MOTEUR-'.$numero,
                'immatriculation' => 'EL'.$numero.'RB',
                'statut' => 'disponible',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('motos_electriques')->insertOrIgnore($chunk);
        }

        $this->command->info('500 motos électriques de charge créées.');
    }
}
