<?php
class CuratescapeTagEnhancements_IndexController extends Omeka_Controller_AbstractActionController
{
    public function init()
    {
        // Let delete-confirm/delete actions find records.
        $this->_helper->db->setDefaultModelName('CuratescapeTagEnhancement');
    }

    public function indexAction()
    {
        $page = max(1, (int) $this->_getParam('page', 1));
        $perPage = (int) get_option('per_page_admin');
        $table = $this->_helper->db->getTable('CuratescapeTagEnhancement');
        $records = $table->findBy([], $perPage, $page);
        $total = $table->count();

        Zend_Registry::set('pagination', [
            'page' => $page,
            'per_page' => $perPage,
            'total_results' => $total,
        ]);

        $this->view->records = $records;
        $this->view->total_results = $total;
        $this->view->without_items = array_filter($records, function ($record) {
            return !$this->_hasItems($record);
        });
    }

    public function addAction()
    {
        $csrf = new Omeka_Form_SessionCsrf;

        if ($this->getRequest()->isPost()) {
            if (!$csrf->isValid($_POST)) {
                $this->_helper->flashMessenger(__('Invalid security token.'), 'error');
                $this->_redirect('tag-enhancements/add');
                return;
            }

            $record = new CuratescapeTagEnhancement;
            $this->_populateRecord($record, $_POST);

            try {
                $record->save();
                $this->_flashWarnings($record);
                $this->_helper->flashMessenger(__('Tag enhancement saved.'), 'success');
                $this->_redirect('tag-enhancements');
            } catch (Omeka_Validate_Exception $e) {
                $this->_helper->flashMessenger($e->getMessage(), 'error');
            }
        }

        $this->view->csrf = $csrf->getElement('csrf_token');
    }

    public function editAction()
    {
        $record = $this->_getRecord();
        $csrf   = new Omeka_Form_SessionCsrf;

        if ($this->getRequest()->isPost()) {
            if (!$csrf->isValid($_POST)) {
                $this->_helper->flashMessenger(__('Invalid security token.'), 'error');
                $this->_redirect('tag-enhancements/edit/' . $record->id);
                return;
            }

            $this->_populateRecord($record, $_POST);

            try {
                $record->save();
                $this->_flashWarnings($record);
                $this->_helper->flashMessenger(__('Tag enhancement saved.'), 'success');
                $this->_redirect('tag-enhancements');
            } catch (Omeka_Validate_Exception $e) {
                $this->_helper->flashMessenger($e->getMessage(), 'error');
            }
        }
        $this->_flashWarnings($record);
        $this->view->record = $record;
        $this->view->csrf = $csrf->getElement('csrf_token');
    }
    
    private function _flashWarnings(CuratescapeTagEnhancement $record)
    {
        if (get_option('cte_slug_only') && !$record->slug) {
            $this->_helper->flashMessenger(__('The Curatescape Tag Enhancements plugin is currently configured to show Enhanced Tag content only on landing pages. The saved record will not appear on the public site until it has a landing page slug.'), 'warning');
        }
        if ($record->tag_name && !$this->_hasItems($record)) {
            $this->_helper->flashMessenger(__('No items currently match this tag selection. If a tag was deleted or merged, update the selection.'), 'warning');
        }
    }

    private function _hasItems(CuratescapeTagEnhancement $record)
    {
        return (bool) $this->_helper->db->getTable('Item')->count(['tags' => $record->tag_name]);
    }

    /**
     * JSON suggestions matching all current tags.
     * Match item id or title. Whitespace-only = all available items.
     */
    public function itemSearchAction()
    {
        $rawTerm = (string) $this->_getParam('term', '');
        $term = trim($rawTerm);
        $listAll = $rawTerm !== '' && $term === '';
        $tags = CuratescapeTagEnhancementsPlugin::normalizeTags($this->_getParam('tags', ''));
        $items = [];

        if ($tags !== '' && ($term !== '' || $listAll)) {
            $filters = ['tags' => $tags, 'sort_field' => 'Dublin Core,Title'];

            if (ctype_digit($term)) {
                foreach (get_records('Item', $filters + ['range' => $term], 1) as $item) {
                    $items[$item->id] = $item;
                }
            }

            if ($listAll) {
                $matches = get_records('Item', $filters, 0);
            } else {
                $title = $this->_helper->db->getTable('Element')->findByElementSetNameAndElementName('Dublin Core', 'Title');
                $matches = get_records('Item', $filters + [
                    'advanced' => [['element_id' => $title->id, 'type' => 'contains', 'terms' => $term]],
                ], 20);
            }
            foreach ($matches as $item) {
                $items[$item->id] = $item;
            }
        }

        $this->_helper->json(array_values(array_map(function ($item) {
            return ['id' => (int) $item->id, 'label' => CuratescapeTagEnhancementsPlugin::itemLabel($item)];
        }, $items)));
    }

    protected function _getDeleteConfirmMessage($record)
    {
        return __('This will delete the enhancement for "%s". The tag itself and its items are not affected.', $record->tag_name);
    }

    protected function _getDeleteSuccessMessage($record)
    {
        return __('Tag enhancement deleted.');
    }

    protected function _redirectAfterDelete($record)
    {
        $this->_redirect('tag-enhancements');
    }

    protected function _getDeleteForm()
    {
        // The inherited form assembles its action from the current route, which would point back at delete-confirm.
        $form = parent::_getDeleteForm();
        $form->setAction(url('tag-enhancements/delete/' . (int) $this->_getParam('id')));
        return $form;
    }

    private function _getRecord()
    {
        $id = (int) $this->_getParam('id');
        $record = $this->_helper->db->getTable('CuratescapeTagEnhancement')->find($id);

        if (!$record) {
            throw new Omeka_Controller_Exception_404;
        }

        return $record;
    }

    private function _populateRecord(CuratescapeTagEnhancement $record, array $post)
    {
        $record->tag_name = CuratescapeTagEnhancementsPlugin::normalizeTags($post['tag_name'] ?? '');
        $record->display_title = trim($post['display_title'] ?? '');
        $record->content = trim($post['content'] ?? '');
        $slug = $this->_sanitizeSlug($post['slug'] ?? '');
        $record->slug = $slug !== '' ? $slug : null;
        $record->featured_item_id = !empty($post['featured_item_id']) ? (int) $post['featured_item_id'] : null;
        $record->related_tags = CuratescapeTagEnhancementsPlugin::cleanTags($post['related_tags'] ?? '');
        $record->is_published = (int) !empty($post['is_published']);
    }

    private function _sanitizeSlug($slug)
    {
        $value = strtolower(trim($slug));
        $value = preg_replace('/[^a-z0-9_-]+/', '-', $value);
        return trim($value, '-_');
    }
}
