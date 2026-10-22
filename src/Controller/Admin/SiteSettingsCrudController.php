<?php

namespace App\Controller\Admin;

use App\Entity\SiteSettings;
use App\Service\SiteSettingsProvider;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;
use Symfony\Component\HttpFoundation\Response;

/**
 * Edits the single SiteSettings row (identity, colors, home page texts, contact details).
 *
 * @extends AbstractCrudController<SiteSettings>
 */
class SiteSettingsCrudController extends AbstractCrudController
{
    public function __construct(private readonly SiteSettingsProvider $settingsProvider)
    {
    }

    public static function getEntityFqcn(): string
    {
        return SiteSettings::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('paramètres')
            ->setEntityLabelInPlural('Paramètres du site')
            ->setPageTitle(Crud::PAGE_EDIT, 'Apparence et paramètres du site');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::NEW, Action::DELETE, Action::DETAIL)
            ->remove(Crud::PAGE_EDIT, Action::SAVE_AND_RETURN);
    }

    public function configureAssets(Assets $assets): Assets
    {
        return $assets->addJsFile('admin/settings.js');
    }

    /**
     * There is only one settings row: the list page opens its edit form.
     */
    public function index(AdminContext $context): Response
    {
        return $this->redirectToRoute('admin_site_settings_edit', [
            'entityId' => $this->settingsProvider->getOrCreate()->getId(),
        ]);
    }

    /**
     * Text input holding a #RRGGBB code; settings.js adds a synchronized color swatch next to it.
     */
    private function hexField(string $property, string $label, string $usage): TextField
    {
        $default = SiteSettings::DEFAULT_COLORS[$property];

        return TextField::new($property, $label)
            ->setHelp(\sprintf('%s Par défaut : <code>%s</code>', $usage, $default))
            ->setFormTypeOption('attr', [
                'class' => 'mcm-hex',
                'placeholder' => $default,
                'maxlength' => 7,
                'pattern' => '#?([0-9a-fA-F]{3}|[0-9a-fA-F]{6})',
                'title' => 'Code hexadécimal, par exemple '.$default,
                'spellcheck' => 'false',
                'autocomplete' => 'off',
                'data-default' => $default,
            ]);
    }

    private function sizeField(string $property, string $label, string $unit, int $min, int $max, int $step, string $usage): IntegerField
    {
        return IntegerField::new($property, $label)
            ->setHelp(\sprintf('%s Par défaut : <code>%d %s</code> (de %d à %d).', $usage, SiteSettings::DEFAULT_SIZES[$property], $unit, $min, $max))
            ->setFormTypeOption('attr', ['min' => $min, 'max' => $max, 'step' => $step, 'class' => 'mcm-size', 'data-unit' => $unit])
            ->setFormTypeOption('row_attr', ['class' => 'mcm-size-row']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield FormField::addTab('Couleurs', 'fa fa-palette')
            ->setHelp('Saisissez les couleurs du site public en code hexadécimal (ex. #162233). La pastille à gauche de chaque champ ouvre un sélecteur. Les modifications sont visibles dès l\'enregistrement.');
        yield FormField::addColumn(6);
        yield $this->hexField('primaryColor', 'Couleur principale', 'Liens, boutons, bandeau « Consultations », filets.');
        yield $this->hexField('accentColor', "Couleur d'accent", 'Boutons « S\'abonner », « À la une », dates de l\'agenda.');
        yield $this->hexField('highlightColor', 'Couleur de mise en évidence', 'Catégories des actualités, badges « Communiqué ».');
        yield $this->hexField('inkColor', 'Couleur du texte et des fonds sombres', 'Titres, barre supérieure, newsletter, médiathèque.');
        yield FormField::addColumn(6);
        yield $this->hexField('mutedColor', 'Texte secondaire', 'Paragraphes, dates, légendes.');
        yield $this->hexField('surfaceColor', 'Fond de page', 'Couleur de fond générale.');
        yield $this->hexField('cardColor', 'Fond des blocs', 'En-tête, pied de page, cartes, formulaires.');
        yield $this->hexField('borderColor', 'Bordures', 'Filets et contours des cartes.');

        yield FormField::addTab('Typographie', 'fa fa-text-height')
            ->setHelp('Tailles de police du site public. Les titres sont réduits automatiquement sur téléphone.');
        yield FormField::addColumn(6);
        yield $this->sizeField('fontScale', 'Taille générale du texte', '%', 80, 130, 5, 'Agrandit ou réduit tous les textes (menus, paragraphes, cartes, boutons).');
        yield $this->sizeField('heroTitleSize', "Titre de la page d'accueil", 'px', 32, 96, 1, 'Grand titre du bandeau principal.');
        yield FormField::addColumn(6);
        yield $this->sizeField('pageTitleSize', 'Titres des pages', 'px', 24, 72, 1, 'Titre principal des pages intérieures et des articles.');
        yield $this->sizeField('sectionTitleSize', 'Titres des sections', 'px', 20, 56, 1, 'Ex. « Actualités de l\'action publique », « Ressources pour les professionnels ».');

        yield FormField::addTab('Identité', 'fa fa-landmark');
        yield TextField::new('siteName', 'Nom du site');
        yield TextField::new('siteSubtitle', 'Sous-titre');
        yield TextField::new('footerTagline', 'Phrase du pied de page');

        yield FormField::addTab("Page d'accueil", 'fa fa-house');
        yield FormField::addFieldset('Bandeau principal');
        yield TextEditorField::new('heroTitle', 'Titre')
            ->setNumOfRows(3)
            ->setHelp('Entrée ou Maj + Entrée pour aller à la ligne. Gras et italique sont conservés (l\'italique s\'affiche en couleur secondaire) ; titres, listes et liens sont ignorés.');
        yield TextEditorField::new('heroText', 'Texte')
            ->setNumOfRows(5)
            ->setHelp('Retours à la ligne, gras, italique, liens et listes sont conservés.');
        yield UploadFields::image('heroImage', 'Image du bandeau', 'site')
            ->setHelp("Facultatif : sans image, celle de l'actualité « À la une » est utilisée.");
        yield FormField::addFieldset('Bloc consultations publiques');
        yield TextField::new('consultationTitle', 'Titre')->setHelp('Laisser vide pour masquer le bloc.');
        yield TextareaField::new('consultationText', 'Texte');

        yield FormField::addTab('La ministre', 'fa fa-user-tie')
            ->setHelp('Le message de la ministre se rédige dans Pages → « ministre ». Son nom sert de titre à la page.');
        yield FormField::addColumn(6);
        yield TextField::new('ministerName', 'Nom')->setHelp('Titre de la page La Ministre.');
        yield TextField::new('ministerFunction', 'Fonction');
        yield TextField::new('ministerAppointment', 'Date de nomination');
        yield UploadFields::image('ministerPhoto', 'Portrait officiel', 'site');
        yield FormField::addColumn(6);
        yield FormField::addFieldset('Réseaux sociaux de la ministre')
            ->setHelp('Laisser vide un réseau pour ne pas l\'afficher.');
        yield UrlField::new('ministerFacebookUrl', 'Facebook');
        yield UrlField::new('ministerXUrl', 'X (Twitter)');
        yield UrlField::new('ministerInstagramUrl', 'Instagram');
        yield UrlField::new('ministerLinkedinUrl', 'LinkedIn');
        yield UrlField::new('ministerYoutubeUrl', 'YouTube');

        yield FormField::addTab('Contact et réseaux', 'fa fa-address-book');
        yield TextField::new('address', 'Adresse');
        yield TextField::new('phone', 'Téléphone');
        yield EmailField::new('email', 'E-mail');
        yield TextField::new('openingHours', "Horaires d'ouverture");
        yield UrlField::new('facebookUrl', 'Page Facebook');
        yield UrlField::new('xUrl', 'Compte X (Twitter)');
        yield UrlField::new('youtubeUrl', 'Chaîne YouTube');
    }
}
