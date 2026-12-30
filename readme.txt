=== Vidéos MAF ===
Version : voir maf-videos.php (mises à jour automatiques depuis GitHub)

Gère les vidéos de Mon Appart Facile à un seul endroit (menu « Vidéos » de l'administration).

Une vidéo = une fiche : le lien YouTube suffit. Le titre, la miniature et le format (court ou détaillé) se remplissent tout seuls.
Cases « Mettre en avant sur la home » : téléphones du haut de page (3 formats courts), carte YouTube du haut de page (1 vidéo détaillée), section vidéo de la home.

Codes courts (à placer dans un bloc « Code court ») :
[maf_videos_hero]                 les 3 téléphones et la carte YouTube du haut de la home
[maf_videos_home]                 les onglets « Formats courts / Vidéos détaillées » de la home (5 courts, 4 détaillées)
[maf_videos_page type="long"]     toutes les vidéos détaillées (page Vidéos)
[maf_videos_page type="court"]    tous les formats courts avec filtres par thème (page Vidéos)
[maf_videos_nombre]               nombre de vidéos enregistrées

Lecture : la miniature vient de YouTube ; le lecteur (youtube-nocookie.com) ne se charge qu'au clic, dans une fenêtre.

Le test des 12 colocs (page /test-colocataire/, menu « Vidéos > Test des colocs » pour les chiffres) :
[maf_test_carte]                  grande carte du test (home)
[maf_test_carte style="ligne" de="videos"]   carte d'une ligne (page Vidéos : de="videos", page introuvable : de="introuvable")
[maf_test question="vaisselle"]   une question du test dans un article : vaisselle, salon, samedi, demenage, amis, vendredi
Bandeau, bloc de fin d'article et petite carte sont automatiques dès que l'option maf_t12_lancement contient une date.
Textes : test-emplacements.php. Le contenu du dossier test/ est fabriqué par site/quel-habitant/construire-module.mjs, ne pas le modifier à la main.

Origine des clics (Pretty Links 3.x, écran « Clicks ») : pays ou région, pastille réel / douteux / robot et filtres.
Règles dans clics-origine.php (augmenter MAFV_IP_REGLES après un changement pour tout réanalyser). Base DB-IP Lite dans uploads/maf-ip, renouvelée chaque mois.
Pretty Links 4 a une interface refaite : le module reste muet tant qu'il n'est pas adapté.
