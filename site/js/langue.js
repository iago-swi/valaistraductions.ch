// Page d'entrée : envoie le visiteur vers sa langue. Sur le serveur, .htaccess le fait déjà ;
// ce script sert quand le site est ouvert depuis le disque ou sur un serveur sans .htaccess.
var lang = (navigator.language || 'en').toLowerCase().slice(0, 2);
location.replace((lang === 'fr' || lang === 'de' ? lang : 'en') + '/index.html');
