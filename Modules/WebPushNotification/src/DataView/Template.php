<?php

namespace Modules\WebPushNotification\DataView;

use Illuminate\Http\Request;
use Modules\DataView\ColumnTypes\Integer;
use Modules\DataView\DataGrid;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;

class Template extends DataGrid
{
    protected $primaryColumn = "id";

    protected $itemsPerPage = 10;

    protected $sortOrder = 'desc';

    /**
     * Prepare query builder.
     *
     * @return \Illuminate\Database\Query\Builder
     */
    public function prepareQueryBuilder()
    {
        return DB::table('webpush_notification_templates')
            ->select(
                'id',
                'name',
                'subject',
                'body',
                'is_active',
                'created_at'
            );
    }

    /**
     * Add columns.
     *
     * @return void
     */
    public function prepareColumns()
    {
        $this->addColumn([
            'index' => 'id',
            'label' => 'ID',
            'type' => 'integer',
            'visibility' => false,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'name',
            'label' => 'Template name',
            'type' => 'string',
            'searchable' => true,
            'filterable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'subject',
            'label' => 'Notification title',
            'type' => 'string',
            'searchable' => true,
            'filterable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'body',
            'label' => 'Notification message',
            'type' => 'string',
            'searchable' => true,
            'filterable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'is_active',
            'label' => 'Status',
            'type' => 'boolean',
            'searchable' => true,
            'filterable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'created_at',
            'label' => 'Created At',
            'type' => 'datetime',
            'searchable' => false,
            'filterable' => true,
            'sortable' => true,
        ]);
    }

    /**
     * Prepare actions.
     *
     * @return void
     */
    public function prepareActions()
    {
        // if (bouncer(\Illuminate\Support\Facades\Auth::getDefaultDriver())->hasPermission('push-notification-template.edit')) {
        //     $this->addAction([
        //         'icon' => 'edit',
        //         'title' => 'Update Template',
        //         'method' => 'GET',
        //         'url' => function ($row) {
        //             return route('push-notification-template.edit', $row->id);
        //         },
        //     ]);
        // }

        // if (bouncer(\Illuminate\Support\Facades\Auth::getDefaultDriver())->hasPermission('push-notification-template.destroy')) {
        //     $this->addAction([
        //         'icon' => 'delete',
        //         'title' => 'Delete',
        //         'method' => 'DELETE',
        //         'url' => function ($row) {
        //             return route('push-notification-template.destroy', $row->id);
        //         },
        //     ]);
        // }
    }

    /**
     * Prepare mass actions.
     *
     * @return void
     */
    public function prepareMassActions()
    {
        // if (bouncer(\Illuminate\Support\Facades\Auth::getDefaultDriver())->hasPermission('push-notification-template.create')) {
        //     $this->addMassAction([
        //         'icon' => 'add',
        //         'title' => 'Create Template',
        //         'method' => 'GET',
        //         'action' => 'text-amber-100 bg-primary-100',
        //         'url' => 'push-notification-template.create',
        //     ]);
        // }
    }
}
