<?php

namespace app\Application\Help;

use app\Modules\Instructions\Domain\InstructionPlanLimit;
use app\Modules\Onboarding\Domain\OnboardingPlanLimit;
use yii\db\Connection;
use yii\db\Query;
use yii\helpers\HtmlPurifier;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;

final class PublicHelpCatalog
{
    public const TARGETS = [
        '/owner' => ['overview.heading','overview.navigation','overview.status','overview.launch','overview.details','overview.products','overview.appearance','overview.publication','overview.work'],
        '/owner/store/settings' => ['settings.heading','settings.main','settings.contacts','settings.seller','settings.fulfillment'],
        '/owner/products' => ['products.heading','products.create'],
        '/owner/products/new' => ['product.name','product.address','product.price','product.category','product.description'],
        '/owner/products/edit' => ['product.name','product.address','product.price','product.category','product.description','product.gallery','product.characteristics','product.options','product.variants'],
        '/owner/media' => ['media.heading','media.filters','media.storage'],
        '/owner/store/pages' => ['pages.required-heading','pages.create'],
        '/owner/store/appearance' => ['editor.tools','editor.history','editor.draft-status','editor.menu.layout','editor.menu.style','editor.menu.pages','editor.menu.templates','editor.menu.menus','editor.menu.settings'],
        '/owner/store/publication' => ['publication.status'],
        '/owner/inventory' => ['inventory.heading','inventory.availability','inventory.documents','inventory.warehouses','inventory.reservations'],
        '/owner/buyers' => ['buyer-settings.heading','buyer-settings.account','buyer-settings.guest-orders','buyer-settings.email-login'],
        '/owner/notifications' => ['notifications.heading','notifications.channels','notifications.recipients'],
        '/owner/exchange' => ['import.heading','import.source','import.mapping','jobs.heading','jobs.status','integration.connection','integration.scope','integration.schedule','integration.status'],
    ];

    public function __construct(private readonly Connection $db, private readonly array $profiles) {}

    public function build(int $key, string $path, string $plan, array $granted): array
    {
        $profile = $this->profiles[$key] ?? [];
        if (($profile['enabled'] ?? false) !== true) throw new NotFoundHttpException();
        if (!isset(self::TARGETS[$path]) || !in_array($path, $profile['paths'] ?? [], true)) throw new BadRequestHttpException('Unknown help path.');
        $project = (new Query())->from('support_projects')->where(['public_key' => $key, 'enabled' => 1])->one($this->db);
        $params = (new Query())->from('params')->where(['public_key' => $key, 'run' => 1])->exists($this->db);
        if (!$project || !$params || !(new Query())->from('users')->where(['id' => $project['owner_public_key'], 'status' => 1])->exists($this->db) || !(new Query())->from('users')->where(['id' => $key, 'status' => 1])->exists($this->db)) throw new NotFoundHttpException();
        $modules = array_intersect(['instructions','hints','onboarding'], $profile['modules'] ?? [], $granted);
        $instructions = in_array('instructions', $modules, true) && InstructionPlanLimit::forPlan($plan)->enabled;
        $onboarding = OnboardingPlanLimit::forPlan($plan)->enabled;
        $result = ['version' => 1, 'pathname' => $path, 'categories' => [], 'articles' => [], 'hints' => [], 'tours' => []];
        $categoryIds = [];
        if ($instructions) {
            foreach ($this->rows('sw_instruction_categories', ['public_key' => $key, 'is_active' => true]) as $row) $categoryIds[(int)$row['id']] = $row;
            foreach ($this->rows('sw_instruction_articles', ['public_key' => $key, 'is_active' => true, 'id' => $profile['items']['articles'] ?? []]) as $row) {
                $id = (int)$row['id'];
                if ($row['admin_blocked'] || $this->hasRoles('sw_instruction_article_roles', 'article_id', $id) || !$this->pageAllowed('sw_instruction_article_urls', 'article_id', $id, $path)) continue;
                $category = $row['category_id'] === null ? null : (int)$row['category_id'];
                if ($category !== null && !isset($categoryIds[$category])) continue;
                if (strlen($row['html']) > 131072) continue;
                $html = HtmlPurifier::process($row['html'], ['HTML.Allowed' => 'p,br,h2,h3,h4,ul,ol,li,strong,em,b,i,code,pre,blockquote']);
                if (strlen($html) > 32768) continue;
                $result['articles'][] = ['id' => $id, 'categoryId' => $category, 'title' => $this->text($row['title'],255), 'html' => $html];
                if (count($result['articles']) >= 60) break;
            }
            $used = array_column($result['articles'], 'categoryId');
            foreach ($categoryIds as $id => $row) {
                if (in_array($id, $used, true)) $result['categories'][] = ['id' => $id, 'title' => $this->text($row['name'],255)];
            }
            // Never emit dangling category IDs when a project exceeds the profile bound.
            $result['categories'] = array_slice($result['categories'],0,20);
            $visible = array_column($result['categories'],'id');
            $result['articles'] = array_values(array_filter($result['articles'], static fn(array $article): bool => $article['categoryId'] === null || in_array($article['categoryId'],$visible,true)));
        }
        $articleIds = array_column($result['articles'], 'id');
        if ($onboarding && in_array('hints',$modules,true)) {
            foreach ($this->rows('sw_onboarding_hints', ['public_key' => $key, 'is_active' => true, 'standalone_enabled' => true, 'id' => $profile['items']['hints'] ?? []]) as $row) {
                $id = (int)$row['id'];
                if (!$this->selectorAllowed($row['selector'],$path) || $this->hasRoles('sw_onboarding_hint_roles','hint_id',$id) || !$this->pageAllowed('sw_onboarding_hint_urls','hint_id',$id,$path)) continue;
                $article = $row['button_instruction_id'] === null ? null : (int)$row['button_instruction_id'];
                $result['hints'][] = ['id' => $id,'title' => $this->text($row['title'],255),'text' => $this->text($row['content'],2000),'selector' => $row['selector'],'articleId' => trim((string)$row['button_url']) === '' && in_array($article,$articleIds,true) ? $article : null];
                if (count($result['hints']) >= 40) break;
            }
        }
        if ($onboarding && in_array('onboarding',$modules,true)) {
            foreach ($this->rows('sw_onboardings', ['public_key' => $key, 'is_active' => true, 'id' => $profile['items']['tours'] ?? []]) as $tour) {
                $id = (int)$tour['id'];
                if ($this->hasRoles('sw_onboarding_roles','onboarding_id',$id)) continue;
                $sections = $this->rows('sw_onboarding_sections',['onboarding_id' => $id,'is_active' => true]);
                if (count($sections) !== 1 || $sections[0]['url'] !== $path || $sections[0]['include_children'] || $sections[0]['include_query']) continue;
                $rows = $this->rows('sw_onboarding_steps',['section_id' => $sections[0]['id'],'is_active' => true]);
                if ($rows === [] || count($rows) > 16) continue;
                $steps = [];
                foreach ($rows as $step) {
                    $hint = empty($step['hint_id']) ? null : (new Query())->from('sw_onboarding_hints')->where(['id' => $step['hint_id'],'public_key' => $key,'is_active' => true])->one($this->db);
                    if ($hint && (!in_array((int)$hint['id'],$profile['items']['hints'] ?? [],true) || $this->hasRoles('sw_onboarding_hint_roles','hint_id',(int)$hint['id']))) break;
                    $selector = trim((string)$step['selector']) !== '' ? $step['selector'] : ($hint['selector'] ?? '');
                    $position = (int)$step['position'];
                    if (!$this->selectorAllowed($selector,$path) || $position < 0 || $position > 3) break;
                    $text = trim((string)$step['text']) !== '' ? $step['text'] : ($hint['content'] ?? '');
                    $steps[] = ['id' => (int)$step['id'],'text' => $this->text($text,2000),'selector' => $selector,'position' => $position];
                }
                if (count($steps) !== count($rows)) continue;
                $result['tours'][] = ['id' => $id,'title' => $this->text($tour['title'],255),'screen' => $path === '/owner/store/appearance' ? 'home' : null,'steps' => $steps];
                if (count($result['tours']) >= 20) break;
            }
        }
        if (strlen(json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) > 524288) throw new \yii\web\ServerErrorHttpException('Help catalog exceeds its bound.');
        return $result;
    }

    private function rows(string $table, array $where): array
    {
        $order = $this->db->schema->getTableSchema($table)->getColumn('sort_order') === null ? ['id' => SORT_ASC] : ['sort_order' => SORT_ASC, 'id' => SORT_ASC];
        return (new Query())->from($table)->where($where)->orderBy($order)->limit(1001)->all($this->db);
    }

    private function hasRoles(string $table, string $field, int $id): bool
    {
        return (new Query())->from($table)->where([$field => $id])->exists($this->db);
    }

    private function pageAllowed(string $table, string $field, int $id, string $path): bool
    {
        $urls = (new Query())->from($table)->where([$field => $id])->all($this->db);
        if ($urls === []) return true;
        foreach ($urls as $url) {
            $target = rtrim($url['url'],'/');
            if ($url['include_query'] || !isset(self::TARGETS[$target])) continue;
            if ($path === $target || ($url['include_children'] && str_starts_with($path,$target . '/'))) return true;
        }
        return false;
    }

    private function selectorAllowed(string $selector, string $path): bool
    {
        return in_array($selector, array_map(static fn(string $name): string => '[data-help="' . $name . '"]', self::TARGETS[$path]), true);
    }

    private function text(string $value, int $limit): string
    {
        return mb_substr(strip_tags($value),0,$limit,'UTF-8');
    }
}
