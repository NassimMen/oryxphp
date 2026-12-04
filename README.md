# Oryx : le cockpit d'un explorateur, 100 % PHP

Défi « Re-bienvenue au PHP » (hub Lycée et UFA Robert Schuman), appliqué au sujet national
« L'assistance numérique d'un explorateur en conditions extrêmes », Nuit de l'Info 2026.

## ce video est un Guide comment d'executer le site web local :
il faut installer [Xamp](https://sourceforge.net/projects/xampplite/) 
regarder le video : https://www.youtube.com/watch?v=eXqrgxtGctg

## Contraintes
PHP 8.1+ écrit from scratch : aucun framework, aucune bibliothèque, aucun Composer, aucun JavaScript.
Le navigateur ne reçoit que du HTML, du CSS et du SVG.

## Fonctions
- Cockpit : environnement, risque thermique, prévisions (Open-Meteo), eau et énergie
- Alertes : serpent, orage, coup de chaleur, eau basse
- Carte SVG générée en PHP, ordres au robot, photo de terrain
- Protocoles quotidiens horodatés et journal
- Préparation de sortie : besoins, charge minimale, verdict
- Vigilance : inactivité, test de réaction, SOS automatique, rapport JSON

## Sans JavaScript
Chaque action est un formulaire, suivi d'une redirection. Le rafraîchissement utilise `meta refresh`,
et le serveur distingue les rechargements automatiques des gestes humains.
Conséquences : pas de son, de vibration, de GPS navigateur ni d'accéléromètre. La chute est simulée,
la position du camp se saisit à la main et le temps de réaction inclut le délai réseau.

## Limites
Capteurs corporels, robots, RFID, eau et énergie sont simulés. Aucun message n'est envoyé au QG ni aux secours.
Seuils et score sont indicatifs, sans validation médicale. Prototype mono-utilisateur sans authentification :
ne pas l'exposer sur Internet tel quel. Les données sont dans `data/`, hors de la racine web.
