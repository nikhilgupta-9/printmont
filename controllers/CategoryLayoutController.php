<?php
require_once(__DIR__ . '/../models/CategoryLayoutModel.php');

class CategoryLayoutController {
    private CategoryLayoutModel $layoutModel;

    public function __construct() {
        $this->layoutModel = new CategoryLayoutModel();
    }

    public function getSections(string $target = 'desktop'): array {
        return $this->hydrateConfig($this->layoutModel->getAllSections($target));
    }

    public function getActiveSections(string $target = 'desktop'): array {
        return $this->hydrateConfig($this->layoutModel->getActiveSections($target));
    }

    private function hydrateConfig(array $sections): array {
        foreach ($sections as &$sec) {
            $cfg = [];
            if (!empty($sec['config_json'])) {
                $decoded = json_decode($sec['config_json'], true);
                if (is_array($decoded)) $cfg = $decoded;
            }
            $sec['config'] = $cfg;
            $sec['id'] = (int)$sec['id'];
            $sec['columns_per_row'] = (int)$sec['columns_per_row'];
            $sec['is_slider'] = (int)$sec['is_slider'];
            $sec['product_limit'] = (int)$sec['product_limit'];
            $sec['display_order'] = (int)$sec['display_order'];
        }
        return $sections;
    }

    public function toggleSection(int $id, string $status): array {
        if (!in_array($status, ['active', 'inactive'], true)) {
            return ['success' => false, 'error' => 'Invalid status.'];
        }
        if (!$this->layoutModel->getSectionById($id)) {
            return ['success' => false, 'error' => 'Section not found.'];
        }
        $ok = $this->layoutModel->toggleSectionStatus($id, $status);
        return $ok
            ? ['success' => true, 'message' => 'Section status updated.', 'status' => $status]
            : ['success' => false, 'error' => 'Failed to update section status.'];
    }

    public function reorderSections(array $sectionIds): array {
        $cleanIds = array_values(array_filter(array_map('intval', $sectionIds), fn($v) => $v > 0));
        if (empty($cleanIds)) {
            return ['success' => false, 'error' => 'No valid section IDs provided.'];
        }
        foreach ($cleanIds as $idx => $id) {
            $this->layoutModel->updateSectionOrder($id, $idx + 1);
        }
        return ['success' => true, 'message' => 'Category page sections reordered.'];
    }

    public function createSection(array $data): array {
        $label = trim((string)($data['label'] ?? ''));
        $type = trim((string)($data['section_type'] ?? ''));
        $target = in_array($data['page_target'] ?? '', ['desktop', 'mobile'], true) ? $data['page_target'] : 'desktop';

        if ($label === '') {
            return ['success' => false, 'error' => 'Section label is required.'];
        }
        if ($type === '') {
            return ['success' => false, 'error' => 'Section type is required.'];
        }

        $key = trim((string)($data['section_key'] ?? ''));
        if ($key === '') {
            $prefix = $target === 'mobile' ? 'cat_mob_' : 'cat_desk_';
            $key = $prefix . strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $label)) . '_' . time();
        }

        if ($this->layoutModel->getSectionByKey($target, $key)) {
            return ['success' => false, 'error' => "Section key '{$key}' already exists for {$target}."];
        }

        $configJson = $data['config_json'] ?? null;
        if (is_array($configJson)) {
            $configJson = json_encode($configJson);
        } elseif (is_string($configJson) && trim($configJson) !== '') {
            $decoded = json_decode($configJson, true);
            if (!is_array($decoded)) {
                return ['success' => false, 'error' => 'Invalid JSON in extra settings.'];
            }
            $configJson = json_encode($decoded);
        } else {
            $configJson = null;
        }

        $payload = [
            'page_target'          => $target,
            'section_type'         => $type,
            'section_key'          => $key,
            'label'                => $label,
            'columns_per_row'      => max(1, min(6, (int)($data['columns_per_row'] ?? ($target === 'mobile' ? 2 : 4)))),
            'is_slider'            => !empty($data['is_slider']) ? 1 : 0,
            'api_action'           => trim((string)($data['api_action'] ?? '')) ?: null,
            'category_ids'         => trim((string)($data['category_ids'] ?? '')) ?: null,
            'sub_category_ids'     => trim((string)($data['sub_category_ids'] ?? '')) ?: null,
            'product_ids'          => trim((string)($data['product_ids'] ?? '')) ?: null,
            'product_limit'        => max(1, min(50, (int)($data['product_limit'] ?? 8))),
            'badge_text'           => trim((string)($data['badge_text'] ?? '')) ?: null,
            'background_image_url' => trim((string)($data['background_image_url'] ?? '')) ?: null,
            'banner_target_url'    => trim((string)($data['banner_target_url'] ?? '')) ?: null,
            'config_json'          => $configJson,
            'display_order'        => (int)($data['display_order'] ?? 0),
            'status'               => in_array($data['status'] ?? '', ['active', 'inactive'], true) ? $data['status'] : 'active',
        ];

        $id = $this->layoutModel->createSection($payload);
        if ($id > 0) {
            return ['success' => true, 'message' => 'Section created successfully.', 'id' => $id];
        }
        return ['success' => false, 'error' => 'Failed to create section.'];
    }

    public function updateSection(int $id, array $data): array {
        $existing = $this->layoutModel->getSectionById($id);
        if (!$existing) {
            return ['success' => false, 'error' => 'Section not found.'];
        }

        $update = [];
        foreach (['label', 'section_type', 'section_key', 'api_action', 'category_ids', 'sub_category_ids', 'product_ids', 'badge_text', 'background_image_url', 'banner_target_url', 'status'] as $field) {
            if (array_key_exists($field, $data)) {
                $val = trim((string)($data[$field] ?? ''));
                if ($field === 'status') {
                    $update['status'] = in_array($val, ['active', 'inactive'], true) ? $val : $existing['status'];
                } elseif (in_array($field, ['label', 'section_type', 'section_key'], true)) {
                    if ($val !== '') $update[$field] = $val;
                } else {
                    $update[$field] = $val !== '' ? $val : null;
                }
            }
        }

        if (isset($update['section_key']) && $update['section_key'] !== $existing['section_key']) {
            $dup = $this->layoutModel->getSectionByKey($existing['page_target'], $update['section_key']);
            if ($dup && (int)$dup['id'] !== $id) {
                return ['success' => false, 'error' => "Section key '{$update['section_key']}' is already in use."];
            }
        }

        if (array_key_exists('columns_per_row', $data)) {
            $update['columns_per_row'] = max(1, min(6, (int)$data['columns_per_row']));
        }
        if (array_key_exists('is_slider', $data)) {
            $update['is_slider'] = !empty($data['is_slider']) ? 1 : 0;
        }
        if (array_key_exists('product_limit', $data)) {
            $update['product_limit'] = max(1, min(50, (int)$data['product_limit']));
        }
        if (array_key_exists('display_order', $data)) {
            $update['display_order'] = (int)$data['display_order'];
        }
        if (array_key_exists('config_json', $data)) {
            $cfg = $data['config_json'];
            if (is_array($cfg)) {
                $update['config_json'] = json_encode($cfg);
            } elseif (is_string($cfg) && trim($cfg) !== '') {
                $decoded = json_decode($cfg, true);
                if (!is_array($decoded)) {
                    return ['success' => false, 'error' => 'Invalid JSON in extra settings.'];
                }
                $update['config_json'] = json_encode($decoded);
            } else {
                $update['config_json'] = null;
            }
        }

        $ok = $this->layoutModel->updateSection($id, $update);
        return $ok
            ? ['success' => true, 'message' => 'Section updated successfully.']
            : ['success' => false, 'error' => 'No changes saved.'];
    }

    public function deleteSection(int $id): array {
        if (!$this->layoutModel->getSectionById($id)) {
            return ['success' => false, 'error' => 'Section not found.'];
        }
        $ok = $this->layoutModel->deleteSection($id);
        return $ok
            ? ['success' => true, 'message' => 'Section deleted successfully.']
            : ['success' => false, 'error' => 'Failed to delete section.'];
    }

    public function resetDefaults(string $target = 'desktop'): array {
        $target = in_array($target, ['desktop', 'mobile'], true) ? $target : 'desktop';
        $this->layoutModel->seedDefaults($target);
        return ['success' => true, 'message' => ucfirst($target) . ' category layout reset to defaults.'];
    }
}
