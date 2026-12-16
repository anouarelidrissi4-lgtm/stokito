<x-legal-page title="Politique de confidentialité" ref="SP-PRIV" updated="07/12/2026">
<h2>1. Qui sommes-nous ?</h2>
<p>Stokito (stokito.com) est un logiciel en ligne de gestion de stock, de devis et de facturation, édité par Anouar Elidrissi, responsable du traitement de vos données (adresse dans les <a href="{{ route('legal.mentions') }}">mentions légales</a>). Pour toute question sur vos données, écrivez à <a href="mailto:contact@stokito.com">contact@stokito.com</a> ou contactez-nous sur WhatsApp au <a href="https://wa.me/212676035777">+212 676 035 777</a>.</p>

<h2>2. Quelles données nous traitons</h2>
<ul>
    <li><strong>Votre compte</strong> : nom, email, téléphone (facultatif), mot de passe (enregistré chiffré, nous ne pouvons pas le lire).</li>
    <li><strong>Votre entreprise</strong> : nom, pays, adresse, identifiants légaux et logo que vous saisissez.</li>
    <li><strong>Vos données de travail</strong> : produits, clients, fournisseurs, devis, bons de livraison, factures, règlements et inventaires que vous créez.</li>
    <li><strong>Données techniques</strong> : adresse IP et journaux de connexion, utilisés pour la sécurité et pour corriger les erreurs.</li>
</ul>

<h2>3. Pourquoi nous les utilisons</h2>
<ul>
    <li>Fournir le service : créer votre espace, enregistrer et afficher vos documents.</li>
    <li>Vous contacter au sujet de votre compte (aide au démarrage, informations importantes sur le service).</li>
    <li>Sécuriser le service et prévenir les abus.</li>
    <li>Comprendre l'utilisation globale du service pour l'améliorer (statistiques internes, sans revente).</li>
</ul>
<p>Vos données de travail vous appartiennent. Nous ne les vendons pas et nous ne les utilisons pas pour de la publicité.</p>

<h2>4. Où sont stockées les données</h2>
<p>Les données sont hébergées sur un serveur situé à Paris (France), dans l'Union européenne. Une sauvegarde automatique est faite chaque nuit ; une copie de cette sauvegarde est chiffrée sur notre serveur avant d’être envoyée sur Google Drive, où elle ne peut pas être lue sans notre clé.</p>
<p><strong>Scanner de factures (IA)</strong> : quand vous scannez une facture fournisseur, la photo ou le PDF est transmis à Anthropic (États-Unis), qui fournit le modèle d’intelligence artificielle Claude, uniquement pour en lire le contenu. Stokito supprime le fichier juste après la lecture ; seules les informations que vous enregistrez dans le bon de commande restent dans votre espace. Si vous ne souhaitez pas cette transmission, n’utilisez pas le scanner : la saisie manuelle reste possible.</p>
<p><strong>Scanner de chèques (IA)</strong> : de la même façon, la photo d’un chèque ou d’un effet que vous scannez (qui peut montrer le nom du titulaire et des coordonnées bancaires) est transmise à Anthropic uniquement pour la lire. Stokito supprime le fichier juste après la lecture.</p>
<p><strong>Copilot (IA)</strong> : les messages que vous écrivez au Copilot, et les informations de votre espace qu’il consulte pour vous répondre (produits, clients, chiffres), sont transmis à Anthropic uniquement pour produire la réponse. La conversation est gardée dans votre session de navigation et n’est pas réutilisée pour autre chose.</p>

@if (\App\Support\PayPal::configured() && \App\Support\PayPal::live())
<p><strong>Paiement en ligne</strong> : quand vous payez avec PayPal, vos données de paiement sont saisies chez PayPal et traitées par PayPal. Stokito reçoit la confirmation du paiement : référence, montant et adresse email du compte PayPal.</p>
@endif
<h2>5. Combien de temps</h2>
<p>Tant que votre compte est actif. Si vous demandez la suppression de votre compte, vos données sont effacées, sauf ce que la loi nous oblige à garder. Détails : <a href="{{ route('legal.suppression') }}">supprimer votre compte</a>.</p>

<h2>6. Vos droits</h2>
<p>Vous pouvez demander l'accès à vos données, leur correction, leur export ou leur suppression, en nous écrivant sur WhatsApp. Selon votre pays, ces droits sont prévus notamment par le RGPD (Union européenne) et la loi 09-08 (Maroc).</p>

<h2 id="cookies">7. Cookies et mesure d’audience</h2>
<p>Stokito utilise les cookies nécessaires au fonctionnement : session de connexion, sécurité des formulaires et langue choisie. Ils ne demandent pas votre accord.</p>
<p>Sur le site public (accueil, blog, outils gratuits, connexion et inscription), nous mesurons l’audience avec <strong>Google Analytics</strong>, chargé par Google Tag Manager, <strong>uniquement si vous cliquez sur « Accepter »</strong> dans le bandeau. Google Analytics dépose alors des cookies (_ga, _ga_…) et nous indique les pages vues, d’où viennent les visites (moteur de recherche, réseau social, lien) et le nombre d’inscriptions et de démos. Ces mesures sont traitées par Google Ireland Limited ; des transferts vers les États-Unis sont possibles. L’intérieur de votre espace Stokito (vos documents, vos clients, vos chiffres) n’est pas mesuré.</p>
<p>Toujours avec votre accord, nous utilisons <strong>Microsoft Clarity</strong> (Microsoft Corporation) sur les pages publiques pour comprendre comment le site est utilisé : cartes de chaleur (où l’on clique, jusqu’où l’on fait défiler) et enregistrements anonymes de navigation. Les champs de formulaire sont masqués et rien n’est enregistré à l’intérieur de votre espace Stokito. Clarity dépose des cookies (_clck, _clsk) ; les données sont traitées par Microsoft selon sa politique de confidentialité, des transferts vers les États-Unis sont possibles.</p>
<p>Avec le même accord, nous mesurons aussi l’efficacité de nos publicités sur Facebook et Instagram avec le <strong>pixel Meta</strong> (Meta Platforms Ireland Ltd), chargé par le site lui-même, seulement après votre accord. Il dépose des cookies (_fbp, _fbc) et indique à Meta qu’une personne venue d’une de nos publicités a visité le site ou créé un compte, pour compter les inscriptions obtenues par chaque publicité. Ces données sont traitées par Meta selon sa propre politique de confidentialité.</p>
<p>Toujours avec ce même accord, lorsque vous créez un compte, Stokito envoie aussi cette inscription à Meta depuis nos serveurs (API de conversions) pour compter les inscriptions même si votre navigateur bloque le pixel : votre e-mail et votre numéro de téléphone sont alors transformés en empreinte illisible (hachage SHA-256) avant l'envoi, avec votre adresse IP et le type de navigateur. Le pixel Meta peut aussi, sur les formulaires, transmettre à Meta votre e-mail et votre numéro de téléphone sous forme hachée (appariement avancé) pour reconnaître le compte Meta qui a vu la publicité. Un cookie technique « stk_consent » mémorise votre choix. Si vous refusez, rien n'est envoyé.</p>
<p>Si vous cliquez sur « Refuser », rien n’est chargé. Vous pouvez changer d’avis à tout moment avec le lien « Gérer les cookies » en bas des pages, ou ici : <button type="button" onclick="window.stkConsent && stkConsent.open()" class="font-semibold underline decoration-[#ffcc00] decoration-2">Gérer les cookies</button>.</p>
</x-legal-page>
