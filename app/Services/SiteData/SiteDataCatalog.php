<?php

namespace App\Services\SiteData;

use App\Models\Account;
use App\Models\AccountCategory;
use App\Models\AccountTask;
use App\Models\AdvertisingLicence;
use App\Models\AppSettings;
use App\Models\Article;
use App\Models\Backlink;
use App\Models\CollectionPage;
use App\Models\CollectionPageItem;
use App\Models\Employee;
use App\Models\FaqEntry;
use App\Models\ImageProject;
use App\Models\ImageProperties;
use App\Models\Lead;
use App\Models\ManualMarketUnit;
use App\Models\MarketDeed;
use App\Models\MarketingChecklist;
use App\Models\MarketingChecklistItem;
use App\Models\MarketingMethod;
use App\Models\MarketPriceStat;
use App\Models\MarketQuarter;
use App\Models\MarketTypeStat;
use App\Models\Project;
use App\Models\Properties;
use App\Models\SeoMeta;
use App\Models\Subscription;
use App\Models\TaskTemplate;
use App\Models\UsefulLink;
use App\Models\WeeklyTaskCategory;
use App\Models\WeeklyTaskItem;
use App\Models\WeeklyTaskList;
use App\Models\WeeklyTaskTemplate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * The site's data as the AI agent may see and change it, one entry per kind
 * of record. Secrets (account passwords, payment details, the WhatsApp
 * group, AI settings) and the public's names and phone numbers are never
 * listed, so they can neither be read nor written. Articles, FAQ answers,
 * SEO pages and contact requests keep their own dedicated tools.
 *
 * @phpstan-type Definition array{
 *     model: class-string<Model>,
 *     label: string,
 *     about: string,
 *     hidden?: list<string>,
 *     readOnly?: bool,
 *     deletable?: bool,
 *     protectedChildren?: list<string>,
 *     search?: list<string>,
 *     parents?: array<string, string>,
 * }
 */
final class SiteDataCatalog
{
    /**
     * The most records one call returns.
     */
    public const MAX_RECORDS = 100;

    /**
     * @return array<string, Definition>
     */
    public static function definitions(): array
    {
        return [
            'projects' => [
                'model' => Project::class,
                'label' => 'المشاريع',
                'about' => 'Real estate projects shown on the site; each has units.',
                'search' => ['name', 'description', 'location', 'status', 'project_type'],
                'protectedChildren' => ['units'],
            ],
            'units' => [
                'model' => Properties::class,
                'label' => 'الوحدات',
                'about' => 'Units (villas, apartments, floors) inside a project: price, offer, rooms, areas, status.',
                'search' => ['name', 'status', 'type', 'offer', 'facade'],
                'parents' => ['project_id' => 'projects'],
            ],
            'advertising_licences' => [
                'model' => AdvertisingLicence::class,
                'label' => 'رخص الإعلان',
                'about' => 'The advertising licence (رخصة إعلان) of each unit, with its number and expiry date. properties_id is the unit; unit_name is a typed name when no unit is linked.',
                'search' => ['unit_name', 'licence_number', 'note'],
                'parents' => ['properties_id' => 'units'],
            ],
            'project_images' => [
                'model' => ImageProject::class,
                'label' => 'صور المشاريع',
                'about' => 'Image paths of each project. Upload images from the panel.',
                'readOnly' => true,
                'deletable' => true,
                'parents' => ['project_id' => 'projects'],
            ],
            'unit_images' => [
                'model' => ImageProperties::class,
                'label' => 'صور الوحدات',
                'about' => 'Image paths of each unit. Upload images from the panel.',
                'readOnly' => true,
                'deletable' => true,
                'parents' => ['properties_id' => 'units'],
            ],
            'collection_pages' => [
                'model' => CollectionPage::class,
                'label' => 'صفحات التجميع',
                'about' => 'Landing pages that gather chosen projects or units under one slug.',
                'search' => ['slug', 'title', 'description'],
            ],
            'collection_page_items' => [
                'model' => CollectionPageItem::class,
                'label' => 'عناصر صفحات التجميع',
                'about' => 'What each collection page lists (item_type is the model class, item_id its id).',
                'readOnly' => true,
                'deletable' => true,
                'parents' => ['collection_page_id' => 'collection_pages'],
            ],
            'seo_meta' => [
                'model' => SeoMeta::class,
                'label' => 'بيانات SEO للمشاريع والوحدات',
                'about' => 'Search title, description and keywords attached to a project, unit or page (seoable_type and seoable_id).',
                'search' => ['title', 'description', 'keywords'],
            ],
            'site_settings' => [
                'model' => AppSettings::class,
                'label' => 'إعدادات الموقع',
                'about' => 'Home page hero texts, guarantees, default SEO texts and hidden home sections.',
                'hidden' => ['whatsapp_group_id', 'whatsapp_group_name', 'ai_provider', 'ai_model', 'ai_visitor_chat_enabled', 'ai_drafts_enabled', 'ai_triage_enabled'],
            ],
            'market_units' => [
                'model' => ManualMarketUnit::class,
                'label' => 'وحدات السوق المنافسة',
                'about' => 'Competing listings collected from other sites, used to compare prices.',
                'search' => ['name', 'project_name', 'district', 'city', 'kind', 'advertiser'],
            ],
            'market_deeds' => [
                'model' => MarketDeed::class,
                'label' => 'صفقات السوق',
                'about' => 'Recorded market deals imported from market indicators.',
                'readOnly' => true,
            ],
            'market_price_stats' => [
                'model' => MarketPriceStat::class,
                'label' => 'إحصاءات أسعار السوق',
                'about' => 'Price statistics per area and quarter.',
                'readOnly' => true,
            ],
            'market_type_stats' => [
                'model' => MarketTypeStat::class,
                'label' => 'إحصاءات أنواع السوق',
                'about' => 'Deal statistics per property type and quarter.',
                'readOnly' => true,
            ],
            'market_quarters' => [
                'model' => MarketQuarter::class,
                'label' => 'أرباع السوق',
                'about' => 'The quarters market statistics are grouped by.',
                'readOnly' => true,
            ],
            'leads' => [
                'model' => Lead::class,
                'label' => 'العملاء المحتملون',
                'about' => 'Sales leads. Names and phone numbers are withheld; only what they asked about, the date and the classification.',
                'hidden' => ['name', 'phone'],
                'readOnly' => true,
                'deletable' => true,
                'search' => ['property', 'classification'],
            ],
            'employees' => [
                'model' => Employee::class,
                'label' => 'الموظفون',
                'about' => 'Staff and their roles (phone numbers withheld).',
                'hidden' => ['phone'],
                'search' => ['name', 'role'],
            ],
            'weekly_task_lists' => [
                'model' => WeeklyTaskList::class,
                'label' => 'قوائم المهام الأسبوعية',
                'about' => 'One task list per employee per week.',
                'parents' => ['employee_id' => 'employees'],
            ],
            'weekly_task_items' => [
                'model' => WeeklyTaskItem::class,
                'label' => 'المهام الأسبوعية',
                'about' => 'Tasks inside a weekly list, done or not.',
                'search' => ['title'],
                'parents' => ['weekly_task_list_id' => 'weekly_task_lists', 'weekly_task_category_id' => 'weekly_task_categories'],
            ],
            'weekly_task_categories' => [
                'model' => WeeklyTaskCategory::class,
                'label' => 'تصنيفات المهام الأسبوعية',
                'about' => 'Categories that group weekly tasks.',
            ],
            'weekly_task_templates' => [
                'model' => WeeklyTaskTemplate::class,
                'label' => 'قوالب المهام الأسبوعية',
                'about' => 'Tasks added to every new weekly list.',
                'parents' => ['weekly_task_category_id' => 'weekly_task_categories'],
            ],
            'task_templates' => [
                'model' => TaskTemplate::class,
                'label' => 'قوالب مهام الحسابات',
                'about' => 'Tasks added to every new social account.',
            ],
            'marketing_methods' => [
                'model' => MarketingMethod::class,
                'label' => 'طرق التسويق',
                'about' => 'Marketing channels the team uses.',
            ],
            'marketing_checklists' => [
                'model' => MarketingChecklist::class,
                'label' => 'قوائم التسويق',
                'about' => 'Marketing checklists.',
            ],
            'marketing_checklist_items' => [
                'model' => MarketingChecklistItem::class,
                'label' => 'بنود قوائم التسويق',
                'about' => 'Items of each marketing checklist, done or not.',
                'search' => ['title'],
                'parents' => ['marketing_checklist_id' => 'marketing_checklists'],
            ],
            'accounts' => [
                'model' => Account::class,
                'label' => 'حسابات التواصل',
                'about' => 'Social and service accounts. Passwords are never shown.',
                'hidden' => ['password'],
                'readOnly' => true,
                'deletable' => true,
                'search' => ['name', 'url'],
            ],
            'account_categories' => [
                'model' => AccountCategory::class,
                'label' => 'تصنيفات الحسابات',
                'about' => 'Groups of accounts.',
                'readOnly' => true,
                'deletable' => true,
            ],
            'account_tasks' => [
                'model' => AccountTask::class,
                'label' => 'مهام الحسابات',
                'about' => 'Tasks per account, done or not.',
                'search' => ['title'],
                'parents' => ['account_id' => 'accounts'],
            ],
            'subscriptions' => [
                'model' => Subscription::class,
                'label' => 'الاشتراكات',
                'about' => 'Paid subscriptions with amounts and expiry dates. Payment details are never shown.',
                'hidden' => ['payment_account'],
                'readOnly' => true,
                'deletable' => true,
                'search' => ['name', 'note'],
                'parents' => ['account_id' => 'accounts'],
            ],
            'articles' => [
                'model' => Article::class,
                'label' => 'المقالات',
                'about' => 'Blog articles. Read and write them with the article tools; listed here so they can be deleted.',
                'readOnly' => true,
                'deletable' => true,
                'search' => ['title'],
            ],
            'faq_entries' => [
                'model' => FaqEntry::class,
                'label' => 'الأسئلة الشائعة',
                'about' => 'FAQ answers. Write them with the FAQ tools; listed here so they can be deleted.',
                'readOnly' => true,
                'deletable' => true,
                'search' => ['question', 'answer'],
            ],
            'useful_links' => [
                'model' => UsefulLink::class,
                'label' => 'روابط مفيدة',
                'about' => 'Useful links kept for the team.',
                'search' => ['name', 'url', 'benefit'],
            ],
            'backlinks' => [
                'model' => Backlink::class,
                'label' => 'الروابط الخلفية',
                'about' => 'Sites linking to kayanalnhda.sa and their visits.',
                'search' => ['name', 'url', 'target_url'],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::definitions());
    }

    /**
     * @return Definition
     */
    public static function definition(string $key): array
    {
        return self::definitions()[$key] ?? throw new InvalidArgumentException("Unknown data set [{$key}].");
    }

    public static function model(string $key): Model
    {
        return new (self::definition($key)['model']);
    }

    /**
     * @return Builder<Model>
     */
    public static function query(string $key): Builder
    {
        return self::model($key)->newQuery()->select(self::readableColumns($key));
    }

    /**
     * Every column except the withheld ones.
     *
     * @return list<string>
     */
    public static function readableColumns(string $key): array
    {
        $hidden = self::definition($key)['hidden'] ?? [];

        return array_values(array_diff(array_keys(self::columns($key)), $hidden));
    }

    /**
     * The fields an update or create may set: the model's fillable fields
     * that are not withheld. Nothing for a read-only set.
     *
     * @return list<string>
     */
    public static function editableFields(string $key): array
    {
        $definition = self::definition($key);

        if ($definition['readOnly'] ?? false) {
            return [];
        }

        return array_values(array_intersect(
            self::model($key)->getFillable(),
            self::readableColumns($key),
        ));
    }

    public static function isDeletable(string $key): bool
    {
        $definition = self::definition($key);

        return $definition['deletable'] ?? ! ($definition['readOnly'] ?? false);
    }

    /**
     * @return array<string, array{type: string, nullable: bool, length: ?int, hasDefault: bool}>
     */
    public static function columns(string $key): array
    {
        static $cache = [];

        $table = self::model($key)->getTable();

        if (! isset($cache[$table])) {
            $cache[$table] = [];

            foreach (Schema::getColumns($table) as $column) {
                preg_match('/\((\d+)\)/', (string) $column['type'], $length);

                $cache[$table][$column['name']] = [
                    'type' => strtolower((string) $column['type_name']),
                    'nullable' => (bool) $column['nullable'],
                    'length' => isset($length[1]) ? (int) $length[1] : null,
                    'hasDefault' => $column['default'] !== null || (bool) ($column['auto_increment'] ?? false),
                ];
            }
        }

        return $cache[$table];
    }

    /**
     * Data sets whose records point at this one.
     *
     * @return array<string, string> child key => foreign key
     */
    public static function children(string $key): array
    {
        $children = [];

        foreach (self::definitions() as $childKey => $definition) {
            foreach ($definition['parents'] ?? [] as $foreignKey => $parentKey) {
                if ($parentKey === $key) {
                    $children[$childKey] = $foreignKey;
                }
            }
        }

        return $children;
    }

    /**
     * Validation rules for the given fields, derived from the column types,
     * the model's casts and the known parents.
     *
     * @param  list<string>  $fields
     * @return array<string, list<string>>
     */
    public static function rules(string $key, array $fields, bool $creating): array
    {
        $columns = self::columns($key);
        $casts = self::model($key)->getCasts();
        $parents = self::definition($key)['parents'] ?? [];
        $rules = [];

        foreach ($fields as $field) {
            $column = $columns[$field];
            $fieldRules = [$creating && ! $column['nullable'] && ! $column['hasDefault'] ? 'required' : 'sometimes'];

            if ($column['nullable']) {
                $fieldRules[] = 'nullable';
            }

            $cast = strtolower((string) ($casts[$field] ?? ''));

            $fieldRules = [...$fieldRules, ...match (true) {
                $cast === 'boolean' || $cast === 'bool' || $column['type'] === 'boolean' => ['boolean'],
                in_array($cast, ['array', 'json', 'collection'], true) => ['array'],
                str_starts_with($cast, 'date') || in_array($column['type'], ['date', 'datetime', 'timestamp'], true) => ['date'],
                in_array($column['type'], ['integer', 'int', 'bigint', 'smallint', 'mediumint', 'tinyint'], true) => ['integer'],
                in_array($column['type'], ['decimal', 'numeric', 'float', 'double', 'real'], true) => ['numeric'],
                default => ['string', 'max:'.($column['length'] ?? 65000)],
            }];

            if (isset($parents[$field])) {
                $fieldRules[] = 'exists:'.self::model($parents[$field])->getTable().',id';
            }

            $rules[$field] = $fieldRules;
        }

        return $rules;
    }

    /**
     * A record as the agent sees it.
     *
     * @return array<string, mixed>
     */
    public static function present(string $key, Model $record): array
    {
        $visible = self::readableColumns($key);

        return array_intersect_key($record->setVisible($visible)->attributesToArray(), array_flip($visible));
    }
}
