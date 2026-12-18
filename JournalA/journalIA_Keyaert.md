# Journal d'utilisation de l'IA : projet L'Inventaire

- **Projet** : infrastructure de L'Inventaire (Windows Server : AD, DNS, DHCP, GPO, sauvegarde ; sécurité LDAPS)
- **Période couverte** : du 14 au 16 décembre 2026
- **Outil** : Claude (Anthropic), en conversation
- **Ma partie** : tout le côté Windows Server (AD, DNS, DHCP, groupes, GPO, sauvegarde, certificat LDAPS)

## 1. Comment j'ai utilisé l'IA

Je connaissais déjà les étapes de mise en place (vues en cours, et appliquées sur ma VM). Je n'ai donc pas utilisé l'IA pour me dicter la procédure. Je l'ai utilisée pour :

- **Clarifier** des notions que je ne comprenais pas bien (relais DHCP, LDAPS, comptes externes, DNSSEC)
- **Vérifier** mes choix par rapport au plan d'adressage et aux réponses du client
- **Comprendre des erreurs** quand une commande ou un test ne donnait pas le résultat attendu
- **Mettre en forme** la documentation

Pour le code (script PowerShell), j'ai écrit moi-même la structure et j'ai demandé des directions, pas un script prêt à l'emploi, pour comprendre chaque ligne.

## 2. Détail par sujet

| Sujet | Mon point de départ | Ce que j'ai demandé à l'IA | Résultat |
|---|---|---|---|
| **DHCP** | Je connaissais la méthode de mon cours (une plage complète et des exclusions) | Comment ça s'applique quand le serveur est dans un autre VLAN, et pourquoi il n'y a pas d'exclusion ici | J'ai compris le relais et la plage `.100 à .200` ; j'ai créé les étendues moi-même |
| **AD et DNS** | Je connaissais l'ordre et les étapes, j'ai souvent fait le DHCP en premier | Confirmer l'ordre, et le DNS à mettre sur SRV-AD (`127.0.0.1` ou `10.20.20.10`) | DNS mis à `10.20.20.10`, cohérent avec mon plan |
| **Enregistrements DNS** | J'avais créé les hôtes | Ce qui change après la mise à jour du plan, et la zone inverse | Hôtes corrigés, zone inverse ajoutée |
| **Utilisateurs** | J'avais écrit la structure du script (`Import-Csv`, `foreach`, paramètres) | Les cmdlets à utiliser, et la relecture de mon script (mot de passe, noms d'UO, test avec `-WhatIf`) | Script corrigé ; j'ai trouvé seul pourquoi rien n'était créé avec `-WhatIf` |
| **Groupes** | J'avais déjà créé les GG et GL et ajouté les utilisateurs | Confirmer la logique AGDLP et les droits d'après les réponses du client | Groupes d'administration ajoutés de mon côté |
| **Partages, profils, GPO** | Je savais ce que je voulais mettre en place | Où trouver un paramètre, quels droits NTFS, et le diagnostic d'un fond d'écran noir | Vérifications sur mon client (`ipconfig`, `nltest`, `gpresult`) |
| **Sécurité** | J'avais activé DNSSEC et les clichés instantanés | Ce que DNSSEC fait concrètement, et comment récupérer un fichier avec un cliché | Je sais les expliquer et les démontrer |
| **Sauvegarde** | Je voulais mettre en place des backups | Quoi sauvegarder et où (second disque) | Disque `D:` créé, première sauvegarde réussie |
| **LDAPS et certificat** | Je voulais comprendre le rôle du port 636 | Explication de LDAPS, erreurs `certutil` et `openssl`, transfert du certificat | Certificat installé sur Linux avec l'aide d'un camarade |
| **Externes et responsables** | La feuille de route demandait de les séparer | Un éclaircissement, car je ne comprenais pas | Reformulation plus simple ; je crée 2 comptes de test |
| **Documentation** | Je savais ce qu'elle devait contenir | Un squelette `.md` et un schéma des groupes | Captures et choix du contenu faits par moi |
| **Entraînement oral** | Je n'ai pas écrit le code PHP | Des questions sur des extraits pour me préparer | Réponses personnelles, corrigées ensuite |

## 3. Erreurs ou imprécisions de l'IA, et corrections

| Problème | Comment je l'ai détecté | Correction |
|---|---|---|
| Elle a d'abord indiqué `127.0.0.1` comme DNS de SRV-AD | Incohérence avec mon plan | DNS mis à `10.20.20.10` |
| Elle a présenté les 12 employés sans poste comme un argument pour les profils itinérants | J'ai demandé d'où venait cette information | Elle venait du plan, pas d'une demande du client ; c'est resté une option |
| Mot de passe de mon script non converti | Relecture avec elle | Conversion en `SecureString` |
| Commandes Debian pour installer le certificat | Mon Linux utilise `ca-trust` | Commandes adaptées à la famille RHEL |
| `certutil -ca.cert` sans guillemets | Erreur dans PowerShell | Guillemets autour de l'option |
| Explication trop compliquée de la séparation des externes | Je n'ai pas compris | Reformulée plus simplement |

## 4. Ce que j'ai vérifié par moi-même

- Chaque configuration a été testée sur mon serveur ou sur ma VM cliente (`ipconfig /all`, `nslookup`, `nltest`, `gpresult`, `Test-NetConnection`, `openssl s_client`).
- Les valeurs (adresses, noms de groupes, OU) ont été comparées à mon plan d'adressage et aux réponses du client.
- Quand une réponse ne correspondait pas à ce que je voyais, je l'ai signalé.

## 5. Ce que j'ai appris ou consolidé

- Pourquoi une étendue DHCP par VLAN, et le rôle du relais
- AGDLP : utilisateurs, groupes globaux, groupes locaux, droits
- La différence entre un bail et une réservation DHCP
- LDAPS : le certificat et la confiance envers l'autorité de certification
- Clichés instantanés (récupérer un fichier) et sauvegarde (récupérer un serveur)
- Un VLAN sépare des réseaux, pas des comptes : restreindre les ouvertures de session passe par une GPO

## 6. Limites

- L'IA n'a pas accès à mon serveur : ce qu'elle propose est à tester et à adapter.
- Elle ne connaît que ce que je lui donne : en cas de doute, le plan d'adressage et l'énoncé font foi.
- Je reste responsable de ce que je rends et je dois pouvoir expliquer chaque configuration à l'oral.



# Historique des prompts : projet L'Inventaire

Liste de mes messages envoyés à Claude dans cette conversation, dans l'ordre.
L'orthographe et les fautes de frappe sont corrigées ; le sens et le ton sont conservés.
Les longs collages (plan, fichiers, sorties de commandes, code) sont résumés entre crochets.
Les réponses de l'IA ne sont pas reproduites.

## Phase 1 : DHCP, AD et DNS

1. [collage du plan d'adressage] J'ai un plan d'adressage, je dois faire un DHCP, un DNS et un AD, je capte pas trop le DHCP, comment le faire à partir d'ici ?
2. Mais il me dit, dans la section DHCP DNS, que l'option DNS c'est 10.20.20.10
3. OK, 127.0.0.1 c'est localhost, donc lui-même, c'est vrai. J'ai redémarré, on fait l'AD avant le DHCP ?
4. Bah, j'ai souvent fait d'abord le DHCP, mais pas grave. Je fais quoi ensuite, du coup ?
5. OK
6. C'est fait
7. C'est déjà installé, je veux juste le configurer. En mode, les VLAN, on ne les a pas faits en DHCP, donc bon
8. Non, mais DHCP, je dois faire quoi comme scope, etc., depuis le début, mdr
9. Attends, attends, je capte rien. Reprenons : quand on nous a appris, on faisait un scope sur 192.168.1.0/24 et un scope jusqu'au 1.255, avec une exclusion pour le routeur/passerelle 1.1, qui était le serveur lui-même, pareil pour le DNS.
10. Mais donc je vais faire un scope par VLAN ?
11. Mais ici, ma passerelle, il est mis que c'est le .1 des VLAN, donc je l'ai en exclusion ? Elle ne peut pas être donnée ?
12. OK, je comprends
13. Et donc, quand le premier scope est fait, je fais juste les autres ?
14. Pour le .70, les imprimantes, on fait quoi ?
15. Donc je ne fais pas de scope pour le 70 ?
16. OK, je vois, j'ai fait le DHCP.

## Phase 2 : UO, utilisateurs, groupes

17. OK, mais le DHCP, je peux aller faire l'AD maintenant, avec les UO et les users ?
18. OK, les users, je fais les 35 ?
19. Je vais découvrir à faire un script. Je veux bien les directions à prendre. Une variable qui va récupérer le CSV. Une boucle for qui parcourt chaque ligne. Créer un user, définir les paramètres que j'ai, et le mettre dans la zone qu'il faut.
20. C'est un txt, mais bien ligne par ligne, c'est grave ?
21. Parfait, maintenant ce qu'il me faut, c'est comment on crée un user, et pouvoir définir les propriétés de cet objet, du coup
22. D'accord, je vois le principe, j'ai fait moi-même de mon côté ça [début de script : Import-Csv et foreach]. Juste un oui ou non ?
23. Le logon name, c'est demandé ? Enfin, le modèle, il le donne, ou je fais comme je veux ?
24. J'ai ça [script PowerShell complet]
25. Ça met que des « new », donc correct, mais là, ça n'en a pas créé, en tout cas je ne les vois pas, où sont-ils passés ?
26. OK, j'ai trouvé la solution. Une fois tout ça fait, par rapport au fichier que je t'ai envoyé, le DNS ou les groupes d'abord ?
27. [fichier reponses_client.md] Ici, j'ai des questions qui ont été posées au client
28. J'ai déjà fait les groupes, GG et GL
29. Fais pas en ligne de commande
30. Les users y sont déjà. Pour les GL, j'ai GL_atl_rw et GL_acc_r
31. Ça aussi, c'est fait.
32. Oui, c'est ce qu'il faut. Les profils itinérants, j'en crée du coup aussi ? Pour les users de ACC, ATL et RES
33. C'est quoi que tu vois, 12 employés ?
34. [fichier materiel.csv] C'est le CSV qui me donne le matériel, extrais-moi les employés qui n'en ont pas, du coup
35. Read & execute, list, read, write ?
36. Non, pardon, pour les Domain Users, en sécurité, sur les profils

## Phase 3 : incident réseau et tests sur le client

37. [capture d'écran de l'erreur AD] En lançant l'AD ce matin, j'ai ça
38. Les deux commandes que tu m'as données marchent, j'ai redémarré la machine, ça persiste, j'ai des services dans ADDS qui sont stopped
39. Je n'ai pas d'IP, mais je suis en virtual switch externe, si jamais
40. Il est disconnected avec la première
41. Attends, j'étais en externe, mais sur un adaptateur, du coup j'ai rebranché l'adaptateur
42. Comment je pourrais tester des users, mais sans utiliser d'autre VM ?
43. Comment récupérer le user local d'un client ?
44. [sortie de Get-LocalUser] Donc là, c'est Administrateur
45. Je veux l'administrateur local, le compte par défaut d'un nouveau client
46. ipconfig /setclassid Ethernet ne fait rien
47. Et le /renew laisse un carré blanc et ça attend

## Phase 4 : plan mis à jour, DNS, GPO

48. [nouveau plan d'adressage] Ici, tiens, le plan a changé, avec le DNS intranet par exemple. Faut-il que je fasse une reverse zone ?
49. Mais je n'ai pas de pointeur possible pour l'hôte intranet, du coup
50. Une GPO pour une background image, c'est où ?
51. Comment j'apporte mon image sur le Windows Server depuis mon PC ?
52. Pour le service de bureau à distance sur le client, avec lusrmgr, c'est où ?
53. Et pour voir le background, c'est en session étendue, du coup ?
54. Parce que j'ai un fond noir
55. Il est accessible par le client, ouais
56. L'obtention des infos, c'est long
57. Par le serveur, j'ai ça [sortie de gpresult /r /scope user]
58. Il cherche. En attendant, la GPO, c'était juste « Background » le nom, ça ne change rien, ça ?
59. Il n'y arrive pas
60. [sorties de ipconfig /all, nslookup et nltest]
61. Bah, tout est bon, ça attend juste longtemps

## Phase 5 : documentation et sécurité

62. Il faut faire une doc maintenant, en .md, avec des screens, etc., non ?
63. Il y a des screens que je ne vais pas mettre, comme ceux de l'installation par exemple
64. C'est quoi toutes les sécurités que je peux mettre en place ? DNSSEC, poubelle AD, shadow copy ?
65. Pour le mot de passe, c'est où ?
66. Tu sais me faire un petit diagramme de ça en markdown ? [arborescence des UO et groupes]
67. J'ai rajouté une UO Admin
68. J'ai aussi un GG_adm et un GG_adm_rw
69. Pardon, GL_adm_rw
70. [commandes Set-ADUser et Get-ADUser] J'ai ça pour modifier le nom de Noël, mais le Set ne veut pas
71. Il ne me faut pas d'accent

## Phase 6 : LDAPS et certificat

72. C'est quoi LDAPS ?
73. Dans l'installation, je laisse les choses cochées par défaut ?
74. Il me dit que s_client, il ne connaît pas, invalide
75. J'ai des trucs à configurer au certificat ? Ou juste télécharger la feature, c'est bon ?
76. [capture de la sortie openssl] Sur Linux, j'ai une réponse
77. [sortie d'erreur certutil] PS C:\WINDOWS\system32> certutil -ca.cert C:\ca-inventaire.cer
78. Une fois que j'ai le certificat ? Fais-le step by step
79. scp C:\ca-inventaire.cer root@10.20.30.10:/home/root/ port 22 timeout
80. Et s'il y a des ACL ?
81. Il a fait la commande sudo, je retest openssl ?
82. OK, j'ai un pote qui peut, je lui donne le certificat avec les lignes, il le scp sur lui en SSH, non ?
83. Il n'a pas « certificate », il peut faire mkdir ?
84. Ce n'est pas ca-trust ?
85. Il me faut une doc pour le certificat ?

## Phase 7 : restrictions par VLAN, externes, responsables

86. J'ai l'Accueil sur le VLAN 40 et l'Assemblage sur le VLAN 50, mais j'arrive à me connecter avec un compte de l'Assemblage en étant en VLAN 40
87. Mais si on n'a pas de PC fixe pour ça, par exemple ici, on a utilisé un user sur une VM pour tester plusieurs users. Ce n'est pas possible de définir des PC accessibles uniquement avec certains VLAN, du coup ?
88. Comment je peux définir un représentant/responsable par UO ? J'ai reçu également cette feuille de route [texte sur l'authentification du personnel et des représentants externes]
89. Je ne comprends pas ton système externe
90. Mais donc, les externes ne sont pas des employés, ni les 12 employés par exemple, donc je ne connais pas les gens externes, ils ne me sont pas fournis. Et pour tes règles, je ne vois pas ce que ça différencie. Je n'ai rien compris à ton rattachement
91. OK, je vois mieux. Le groupe GG_externe, il me servira à quelque chose, même ?
92. D'accord, merci
93. Pour définir l'orga d'un member, c'est dans l'onglet Organisation ? Pour définir 1 responsable par UO, comment je les désigne ?
94. Les imprimantes en VLAN 70, tu penses que je dois créer un scope et faire des réservations pour elles ?
95. Je distribue des suffixes ? Par exemple pour les externes ?

## Phase 8 : clichés instantanés, DNSSEC, sauvegarde

96. Les shadow copies, je peux les créer, mais si j'ai besoin d'en faire quelque chose, je fais comment ? Pareil, DNSSEC, je l'ai activé, mais concrètement, il fait quoi encore ?
97. Je fais les shadow copies sur le C:, hein ?
98. Dans le DHCP, sur un scope VLAN, dans « Address Leases », j'ai supprimé un gars, donc il ne peut plus avoir d'IP, comment je rétablis ?
99. Je ne dois pas créer des postes fixes ? Genre des computers pour les départements dans l'AD ?
100. Pour les backups ?
101. Je n'ai pas Windows Server Backup dans les features
102. OK, une fois installé ?
103. Je dois redémarrer après la création du D: ?
104. Gestion des disques sur le serveur ?
105. Je le vois
106. C'est en anglais, j'ai fait, maintenant c'est dans Windows Server Backup
107. C'est où que je la vois ?
108. OK, les users. Imagine un PC branché en VLAN 40, je sais me connecter avec un mec du VLAN 50, ça donne quoi ? Une GPO pour bloquer ça ?
109. Fallait faire une reverse zone pour extranet et intranet
110. Je dois faire toute la doc maintenant, comment ça se fait ?

## Phase 9 : préparation à l'oral sur le code PHP

111. Tu as accès à ça ? [lien vers l'artefact « L'Inventaire expliqué »] Si oui, je veux que tu fasses le prof qui veut me faire rater, à m'interroger sur le code
112. Stop, c'est vrai que c'est super dur, là. Je pense pas que ça soit des questions comme ça, mais plutôt des parties de code sous les yeux, non ?
113. D'accord, parce que moi, je me suis occupé de tout Windows Server, et là, ils demandent que je connaisse chaque ligne de code, c'est énorme et abusif, non ? Si elle n'existe pas, il retourne une valeur par défaut, si les deux existent, il renvoie celle de la config serveur
114. Au log error. C'est un membre de l'intranet et non de l'extranet. La condition ne passe pas, car il n'est pas dans une OU externe ni dans le groupe
115. Oui, vu qu'il est dans l'UO, donc il a quand même accès.
116. Génère-moi un journal IA en .md
117. Tu m'enfonces, ça ne va pas, haha. Je ne te demandais pas directement les trucs, vu que je savais déjà les étapes avant. Je t'ai simplement demandé les erreurs ou spécifications sur des points. Également de l'éclaircissement
118. OK, pour le code que je t'ai envoyé, donne-moi un ordre logique de l'architecture. Si tu sais
119. Le lien a été mis à jour, le prof ne va pas poser ligne par ligne, mais simplement le fonctionnement de certaines méthodes/fonctions
120. Elle va permettre de vérifier les infos login et mot de passe avec l'AD, donc authentifier ce qu'on a donné. Le mot de passe vide, c'est d'office invalide, donc il y a un garde-fou
121. On récupère les rôles grâce au code directement, qui sont vérifiés et filtrés
122. Bah, un gars de l'intranet ne peut pas se connecter à l'extranet et vice versa, chacun a sa partie. L'OU est également vérifiée, car il faut être dans l'externe obligatoirement
123. Car cela évite la force brute, il bloque la tentative de connexion au bout de 5, quel que soit le mot de passe entré
124. Car à la demande, il vérifie le user chez qui ça arrive ? Wah, je ne sais pas du tout
125. Explique-moi un peu les mots que PHP emploie, comme static, protected, etc.
126. Et en SQL, COALESCE, RESTRICT
127. Fais un md avec tout
128. CONSTRAINT en SQL ?
129. Liste-moi tout ce qu'il y a à faire sur le client pour le rajouter au domaine et pouvoir se connecter avec des gens
130. Le nslookup est « not reachable », pourtant j'ai la bonne IP
131. Il est sur le VLAN extranet 80, donc l'IP, c'est 10.20.80.101. Une autre machine client y arrive, mais pas lui
132. Et si j'ai un DHCP pour le 80, pour les 4 membres de l'extranet ?
133. Mais j'ai déjà l'étendue. Le user 1, machine externe, arrive à se connecter avec un membre externe, mais pas le 2. Les externes ne sont pas censés être connectés au switch ?
134. Oui, mais pourquoi alors le 2e user, sur le switch externe, ne sait pas se connecter avec un externe ?
135. Je dois faire une GPO pour les users externes, pour qu'ils ne puissent pas se connecter sur d'autres ports que 47 et 48
136. Bah, j'ai un problème : c'est qu'une machine externe se branche sur le port 10 par exemple, il peut ouvrir une session d'un externe
137. C'est quoi ob_start ?
138. C'est quoi les ?array ?
139. [extrait de code : private function __construct()] C'est quoi ça ?
140. OK, et les __, ça fait quoi ?
141. La fonction render, elle fait quoi ? Je la vois partout
142. C'est quoi les .htaccess, et __DIR__ ?
143. Les declare
144. extract ?
145. Interdit l'accès à qui au dossier ?
146. C'est quoi les == et === ?
147. C'est quoi spl_autoload_register ?
148. On me demande un historique de prompts
