<?php

namespace App\Content;

/**
 * Initial content of the editorial pages of the "Le ministère" group.
 * Used by the fixtures and by the migration that creates the missing pages.
 */
final class DefaultPages
{
    public const MINISTER_MESSAGE = [
        'title' => 'Message de la ministre',
        'content' => '<p>Chères concitoyennes, chers concitoyens,</p>'
            .'<p>Le droit à une information fiable, plurielle et accessible est au cœur de notre vie démocratique. Dans un environnement où les contenus circulent plus vite que jamais, le Ministère de la Communication, chargé des Médias, a la responsabilité d\'accompagner un écosystème médiatique fort, responsable et ouvert sur l\'avenir.</p>'
            .'<p>Notre action s\'articule autour de priorités claires : soutenir la transformation numérique des rédactions, professionnaliser les métiers de l\'information, valoriser la production audiovisuelle nationale et protéger nos concitoyens, en particulier les plus jeunes, face à la désinformation.</p>'
            .'<p>Ce portail est le vôtre. Il rassemble les décisions, les textes officiels, l\'agenda et les ressources du ministère, afin que chacun puisse suivre l\'action publique en toute transparence et y prendre part à travers les consultations que nous organisons.</p>'
            .'<p>Je vous remercie de votre confiance et de votre engagement pour des médias au service de tous les Béninois.</p>',
    ];

    /** "Le ministère → Présentation": text, highlighted boxes and priorities. */
    public const PRESENTATION = [
        'content' => '<p>Le Ministère de la Communication, en charge des Médias, conduit l’action publique de l’État dans les domaines relevant de la communication et des médias, conformément aux textes en vigueur.</p>'
            .'<p>Il intervient dans un secteur en profonde transformation, marqué par la diversification des médias, la révolution numérique, l’évolution des pratiques professionnelles et l’apparition de nouveaux modes de production et de diffusion des contenus.</p>'
            .'<p>Son action porte notamment sur la structuration et l’évolution du secteur, la professionnalisation des acteurs, la qualité de l’information, le développement des contenus, la transformation des médias de service public et l’adaptation du cadre de la communication et des médias aux nouveaux usages.</p>',
        'blocks' => [
            [
                'title' => 'Notre cap : accompagner la transformation du secteur',
                'color' => 'primary',
                'content' => '<div>Le Bénin dispose d’un secteur des médias et de la communication en pleine évolution.</div>'
                    .'<div><br></div><div>Presse, radio, télévision, médias en ligne, audiovisuel, production de contenus, communication publique et nouveaux usages numériques composent aujourd’hui un environnement professionnel de plus en plus diversifié.</div>'
                    .'<div><br></div><div>Notre rôle est d’accompagner cette évolution, de contribuer à la structuration du secteur et de créer les conditions nécessaires à son développement.</div>'
                    .'<div><br></div><div>Cela passe notamment par la qualité et la fiabilité de l’information, le renforcement des compétences, l’évolution du cadre réglementaire, la transformation numérique, le développement des contenus en langues locales et l’accompagnement des nouveaux métiers.</div>',
            ],
            [
                'title' => 'Comment fonctionne le Ministère ?',
                'color' => 'accent',
                'content' => '<div>Cette rubrique présente les principales structures du Ministère, leurs responsabilités et leurs interactions dans la préparation, la mise en œuvre et le suivi des politiques publiques relevant de la communication et des médias. L’organisation et le fonctionnement des directions techniques et des délégations départementales sont fixés par arrêté de la Ministre.</div>'
                    .'<ul><li><a href="/ministere/missions">Missions et attributions</a></li>'
                    .'<li><a href="/ministere/organisation">Organisation</a></li>'
                    .'<li><a href="/structures">Organismes sous tutelle et structures associées</a></li></ul>',
            ],
        ],
    ];

    public const PRIORITIES = [
        ['Qualité et fiabilité de l’information', 'Renforcer les conditions d’une information professionnelle, vérifiée, contextualisée et accessible.'],
        ['Professionnalisation des acteurs', 'Développer les compétences et accompagner l’évolution des métiers du journalisme, de la presse, de l’audiovisuel et de la communication.'],
        ['Médias de service public', 'Accompagner la transformation des médias de service public, de leurs contenus, de leurs outils et de leurs modes de diffusion.'],
        ['Éducation aux médias et à l’information', 'Donner aux citoyens, particulièrement aux jeunes, les moyens de mieux comprendre les médias, les contenus qu’ils consultent et les informations qui circulent.'],
        ['Contenus et langues locales', 'Favoriser le développement de contenus qui prennent en compte la diversité linguistique et culturelle du Bénin.'],
        ['Transformation numérique', 'Adapter les infrastructures, les pratiques professionnelles et les modes de production et de diffusion aux nouveaux usages.'],
        ['Création numérique', 'Accompagner l’émergence de nouvelles activités liées à la création et à la production de contenus numériques.'],
        ['Communication publique', 'Contribuer à une communication publique accessible, structurée et adaptée aux attentes des citoyens.'],
    ];

    /** "Notre action" pages: page texts (kicker = section heading) and numbered cards. */
    public const ACTION_PAGES = [
        'actions' => [
            'title' => 'Nos actions',
            'kicker' => 'Agir sur le secteur, avec ses acteurs',
            'intro' => 'L’action du Ministère se traduit par des politiques publiques, des projets, des programmes, des actions de renforcement de capacités, des travaux réglementaires et des initiatives conduites avec les professionnels du secteur.',
        ],
        'domaines-intervention' => [
            'title' => 'Domaines d’intervention',
            'kicker' => 'Six champs d’intervention pour un secteur en mutation',
            'intro' => null,
        ],
    ];

    public const ACTIONS = [
        ['Structurer', 'Contribuer à une meilleure organisation du secteur et à l’évolution de son cadre institutionnel et réglementaire.'],
        ['Professionnaliser', 'Renforcer les compétences et accompagner l’évolution des métiers.'],
        ['Transformer', 'Accompagner la transformation numérique des médias, des infrastructures et des pratiques.'],
        ['Développer les contenus', 'Encourager la production de contenus diversifiés, accessibles et adaptés aux publics.'],
        ['Accompagner', 'Créer des conditions favorables au développement des médias, de la presse, de l’audiovisuel et de la création numérique.'],
        ['Informer et sensibiliser', 'Développer l’éducation aux médias et à l’information et faciliter l’accès des citoyens à une meilleure compréhension du secteur.'],
    ];

    public const DOMAINS = [
        ['Médias et presse', 'Presse écrite, radio, télévision, médias en ligne et autres acteurs participant à la production et à la diffusion de l’information.'],
        ['Journalisme et métiers de l’information', 'Journalisme, traitement de l’information, production éditoriale et développement des compétences professionnelles.'],
        ['Audiovisuel et métiers de l’image', 'Production audiovisuelle, réalisation, photographie, vidéo, montage, technique et métiers associés.'],
        ['Communication publique', 'Communication institutionnelle, communication gouvernementale, relations avec les médias et information des citoyens.'],
        ['Numérique et nouveaux usages', 'Médias sociaux, plateformes, transformation numérique, nouveaux formats et nouvelles pratiques de production et de diffusion.'],
        ['Création et contenus', 'Production de contenus audiovisuels et numériques, création, valorisation des langues et cultures et développement de nouvelles activités liées à l’économie des contenus.'],
    ];

    public const PROJECTS_PAGE = [
        'title' => 'Programmes et projets',
        'intro' => 'Les programmes et projets portés par le Ministère pour structurer, moderniser et développer le secteur de l’information, de la communication et des médias.',
    ];

    public const PROJECTS = [
        'Politique nationale de développement des médias 2026-2033',
        'Modernisation des cadres juridique et institutionnel de l’information, de la communication et des médias',
        'Communication gouvernementale territorialisée, de proximité et accessible en langues locales',
        'Professionnalisation et structuration des métiers de la communication et des médias',
        'Production et valorisation des données au service de la viabilité des entreprises du secteur de l’information et de la communication',
        'Content City et développement de l’économie béninoise de la création de contenus',
        'Éducation aux médias et lutte contre les fake news',
        'Modernisation des médias publics, privés et communautaires',
        'Transformation économique et compétitivité des entreprises du secteur de l’information et de la communication',
        'Accès universel, social et multilingue au service audiovisuel et diversification des plateformes nationales de diffusion',
    ];

    public const PAGES = [
        'missions' => [
            'title' => 'Missions et attributions',
            'intro' => "Le Ministère de la Communication, chargé des Médias, conçoit, met en œuvre et évalue la politique de l'État en matière d'information, de communication et de développement des médias.",
            'content' => '<p>Conformément à son décret d\'attributions, le ministère veille notamment à :</p>'
                .'<ul><li>garantir la liberté de la presse et l\'accès équitable de tous les citoyens à l\'information ;</li>'
                .'<li>élaborer et faire appliquer les textes législatifs et réglementaires du secteur ;</li>'
                .'<li>accompagner la modernisation et la transformation numérique des médias publics et privés ;</li>'
                .'<li>coordonner la communication gouvernementale et valoriser l\'action publique ;</li>'
                .'<li>promouvoir l\'éducation aux médias et à l\'information.</li></ul>',
        ],
        'organisation' => [
            'title' => 'Organisation',
            'intro' => "Pour conduire ses missions, le ministère s'appuie sur un cabinet, un secrétariat général, des directions techniques et des organismes placés sous sa tutelle.",
            'content' => '<h2>Le Cabinet de la Ministre</h2>'
                .'<p>Placé sous l\'autorité du Directeur de cabinet, il assiste la Ministre dans la conduite de la politique du ministère et dans ses relations avec les institutions, les partenaires et les professionnels du secteur.</p>'
                .'<h2>Le Secrétariat général</h2>'
                .'<p>Le Secrétaire général assure la coordination administrative et technique des services, le suivi des dossiers et la continuité de l\'action du ministère.</p>'
                .'<h2>Les directions techniques</h2>'
                .'<ul><li>Direction des Médias et de la Régulation</li>'
                .'<li>Direction de la Communication gouvernementale</li>'
                .'<li>Direction de la Transformation numérique des médias</li>'
                .'<li>Direction de la Programmation et de la Prospective</li>'
                .'<li>Direction de l\'Administration et des Finances</li></ul>'
                .'<h2>Les services déconcentrés</h2>'
                .'<p>Des correspondants départementaux relaient l\'action du ministère sur l\'ensemble du territoire et accompagnent les médias de proximité.</p>',
        ],
    ];
}
