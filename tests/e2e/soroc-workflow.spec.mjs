import { test, expect } from '@playwright/test';
import path from 'node:path';

/**
 * Test E2E Playwright du parcours complet SOROC-P :
 * Accueil -> Visite -> Validation -> Retrait -> Livraison -> Secrétariat
 *
 * Prérequis :
 *  - Base initialisée avec un jeu d'utilisateurs par rôle et stock moto électrique libre (DemoBeninSeeder)
 *  - Variables d'environnement optionnelles :
 *      E2E_BASE_URL (défaut: http://127.0.0.1:8000)
 *      E2E_PASSWORD (défaut: Soroc@Test2026!)
 *      E2E_DOSSIER_ID (dossier brouillon prêt pour Visite si on saute l'assistant Accueil)
 */
const PASSWORD = process.env.E2E_PASSWORD || 'Soroc@Test2026!';
const SAMPLE_IMAGE = path.resolve('public/images/logo.png');

async function loginAs(page, email) {
    await page.goto('/connexion');
    await page.fill('input[name="email"]', email);
    await page.fill('input[name="password"]', PASSWORD);
    await page.click('button[type="submit"]');
    await expect(page).toHaveURL(/\/dashboard/);
}

async function logout(page) {
    const logoutBtn = page.locator('form[action$="/logout"] button[type="submit"]').first();
    if (await logoutBtn.isVisible()) {
        await logoutBtn.click();
        await expect(page).toHaveURL(/\/connexion|\/$/);
    }
}

test.describe('Parcours complet SOROC-P : Accueil -> Visite -> Validation -> Retrait -> Livraison -> Secrétariat', () => {
    test('enchaîne les 6 rôles métier avec génération PDF et consultation Secrétariat lecture seule', async ({ page }) => {
        const suffix = Date.now().toString().slice(-6);
        const clientNom = `E2E_${suffix}`;
        const clientPrenom = 'Koffi';

        // 1. ACCUEIL : Création / ouverture assistant d'inscription
        await loginAs(page, process.env.E2E_ACCUEIL_EMAIL || 'accueil@soroc-p.bj');
        await page.goto('/admin/clients/inscription');
        await expect(page.locator('h1')).toContainText(/Inscription|Assistant/i);

        // Étape 1 Éligibilité
        await page.check('input[name="possede_moto_thermiq"][value="1"]');
        await page.check('input[name="a_droit_taxi"][value="1"]');
        await page.click('button[type="submit"]');

        // Étape 2 Client + pièces
        await page.fill('input[name="nom"]', clientNom);
        await page.fill('input[name="prenom"]', clientPrenom);
        await page.fill('input[name="date_naissance"]', '1992-05-15');
        await page.fill('input[name="telephone"]', `+2290197${suffix}`);
        await page.fill('input[name="adresse"]', 'Cotonou, Cadjèhoun');
        await page.fill('input[name="cip"]', `0000${suffix}`);
        await page.fill('input[name="numero_droit_taxi"]', `DT${suffix}`);
        await page.setInputFiles('input[name="cip_client_recto"]', SAMPLE_IMAGE);
        await page.setInputFiles('input[name="photo_client"]', SAMPLE_IMAGE);
        await page.setInputFiles('input[name="droit_taxi"]', SAMPLE_IMAGE);
        await page.click('button[type="submit"]');

        // Étape 3 Garant + localisation + pièces
        await page.fill('input[name="nom"]', clientNom);
        await page.fill('input[name="prenom"]', 'Afiavi');
        await page.fill('input[name="date_naissance"]', '1986-03-20');
        await page.fill('input[name="telephone"]', `+2290196${suffix}`);
        await page.fill('input[name="adresse"]', 'Cotonou, Akpakpa');
        await page.fill('input[name="lien_avec_client"]', 'Sœur');
        await page.fill('input[name="cip"]', `1000${suffix}`);
        await page.setInputFiles('input[name="cip_garant"]', SAMPLE_IMAGE);
        await page.setInputFiles('input[name="photo_garant"]', SAMPLE_IMAGE);
        await page.click('button[type="submit"]');

        // Étape 4 Moto thermique
        await page.fill('input[name="modele"]', 'Thermiq Boxer BM150');
        await page.fill('input[name="immatriculation"]', `BJ${suffix.slice(-5)}RB`);
        await page.fill('input[name="numero_chassis"]', `MD2E2E${suffix}99`);
        await page.setInputFiles('input[name="carte_grise"]', SAMPLE_IMAGE);
        await page.setInputFiles('input[name="photo_moto_thermiq"]', SAMPLE_IMAGE);
        await page.click('button[type="submit"]');

        // Étape 5 Contrat & récapitulatif final
        await page.click('button[type="submit"]');
        const dossierUrl = page.url();
        const dossierIdMatch = dossierUrl.match(/dossiers\/(\d+)/) || dossierUrl.match(/inscription\/(\d+)/);
        const submitFinal = page.locator('button:has-text("Enregistrer en brouillon"), button:has-text("Terminer")').first();
        if (await submitFinal.isVisible()) {
            await submitFinal.click();
        }
        await logout(page);

        // 2. VISITE : Recherche du dossier brouillon -> soumission BROUILLON -> SOUMIS
        await loginAs(page, process.env.E2E_VISITE_EMAIL || 'visite@soroc-p.bj');
        await page.goto(`/admin/visites?search=${encodeURIComponent(clientNom)}`);
        await page.locator(`a:has-text("Traiter la visite")`).first().click();
        await page.fill('#gps_visite_lat', '6.370293');
        await page.fill('#gps_visite_lng', '2.391236');
        await page.fill('textarea[name="avis"]', 'Visite terrain E2E conforme : domicile et garant vérifiés.');
        await page.click('button:has-text("Soumettre le dossier")');
        await expect(page.locator('[role="status"]')).toBeVisible();
        const dossierId = dossierIdMatch ? dossierIdMatch[1] : (page.url().match(/visites\/(\d+)/)?.[1] ?? process.env.E2E_DOSSIER_ID);
        await logout(page);

        // 3. VALIDATION : Décision VALIDER + génération contrat PDF
        await loginAs(page, process.env.E2E_VALIDATION_EMAIL || 'validation@soroc-p.bj');
        await page.goto(`/admin/validation?search=${encodeURIComponent(clientNom)}`);
        await page.locator('a:has-text("Examiner")').first().click();
        await page.fill('#valider_avis', 'Validation E2E conforme.');
        await page.click('button:has-text("Valider")');
        await expect(page.locator('[data-contract-pdf-box]')).toBeVisible();
        await logout(page);

        // 4. RETRAIT : Contrôle physique Thermiq + Bordereau Retrait PDF
        await loginAs(page, process.env.E2E_RETRAIT_EMAIL || 'retrait@soroc-p.bj');
        await page.goto(`/admin/retrait?search=${encodeURIComponent(clientNom)}`);
        await page.locator('a:has-text("Contrôler")').first().click();
        await page.setInputFiles('input[name="photos_retrait[]"]', SAMPLE_IMAGE);
        await page.fill('textarea[name="avis"]', 'Moto Thermiq physiquement conforme E2E.');
        await page.click('button:has-text("Conforme / Valider")');
        await expect(page.locator('text=Bordereau de retrait PDF')).toBeVisible();
        await logout(page);

        // 5. LIVRAISON : Sélection moto électrique libre + droit taxi -> LIVRE + 2 PDFs
        await loginAs(page, process.env.E2E_LIVRAISON_EMAIL || 'livraison@soroc-p.bj');
        await page.goto(`/admin/livraison?search=${encodeURIComponent(clientNom)}`);
        await page.locator('a:has-text("Livrer")').first().click();
        const reserveBtn = page.locator('button:has-text("Réserver")').first();
        if (await reserveBtn.isVisible()) {
            await reserveBtn.click();
        }
        await page.setInputFiles('#liv_droit_taxi', SAMPLE_IMAGE);
        await page.fill('#liv_avis', 'Moto électrique livrée avec succès E2E.');
        await page.click('button:has-text("Attribuer la moto")');
        await expect(page.locator('text=Attestation de mise à disposition PDF')).toBeVisible();
        await expect(page.locator('text=Bordereau de livraison PDF')).toBeVisible();
        await logout(page);

        // 6. SECRÉTARIAT : Lecture seule stricte + fusion PDF dossier complet
        await loginAs(page, process.env.E2E_SECRETARIAT_EMAIL || 'secretariat@soroc-p.bj');
        await page.goto(`/admin/secretariat?search=${encodeURIComponent(clientNom)}`);
        await expect(page.locator('body')).toContainText(clientNom);
        await page.locator('a:has-text("Consulter")').first().click();
        await expect(page.locator('button:has-text("Imprimer le dossier complet")')).toBeVisible();
        await expect(page.locator('text=Importer un document')).toHaveCount(0);
        await expect(page.locator('text=Archiver le dossier')).toHaveCount(0);
    });
});
