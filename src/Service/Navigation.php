<?php

namespace App\Service;

/**
 * Main menu of the public site. Items with "children" are rendered as drop-down menus;
 * "match" lists extra routes that make an entry active (detail pages...).
 */
final class Navigation
{
    /**
     * @return list<array{label: string, route?: string, params?: array<string, string>, match?: list<string>, children?: list<array{label: string, route: string, params?: array<string, string>, match?: list<string>}>}>
     */
    public function mainMenu(): array
    {
        return [
            ['label' => 'Le ministère', 'key' => 'ministere', 'children' => $this->ministrySection()],
            ['label' => 'Notre action', 'key' => 'action', 'children' => [
                ['label' => 'Nos actions', 'route' => 'app_actions'],
                ['label' => "Domaines d'intervention", 'route' => 'app_domains'],
                ['label' => 'Programmes et projets', 'route' => 'app_projects', 'match' => ['app_project_show']],
            ]],
            ['label' => 'Actualités', 'route' => 'app_news', 'match' => ['app_news_show']],
            ['label' => 'Médias et presse', 'key' => 'presse', 'children' => [
                ['label' => 'Espace presse', 'route' => 'app_press'],
                ['label' => "Demande d'accréditation", 'route' => 'app_accreditation'],
                ['label' => 'Médiathèque', 'route' => 'app_mediatheque'],
            ]],
            ['label' => 'Textes et documents', 'route' => 'app_documents'],
        ];
    }

    /**
     * Pages of the "Le ministère" group, also shown as a side menu on those pages.
     *
     * @return list<array{label: string, route: string}>
     */
    public function ministrySection(): array
    {
        return [
            ['label' => 'Présentation', 'route' => 'app_ministry'],
            ['label' => 'La Ministre', 'route' => 'app_minister'],
            ['label' => 'Missions et attributions', 'route' => 'app_missions'],
            ['label' => 'Organisation', 'route' => 'app_organisation'],
            ['label' => 'Organismes sous tutelle', 'route' => 'app_structures'],
        ];
    }
}
