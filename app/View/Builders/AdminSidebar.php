<?php

namespace App\View\Builders;

use App\Constants\Permission;
use App\Foundation\View\Builders\Sidebar;

class AdminSidebar extends Sidebar
{
    protected function handle(): void
    {
        $userRole = $this->user->getRoleString();

        // Dashboard & Collaboration
        $this->add('dashboard', 'Command Center', 'ti ti-layout-dashboard', route('admin.home'));
        $this->add('chat', 'Team Chat', 'ti ti-messages', route('admin.chat'));

        // User & Team Management
        if (
            $this->user->canAny([
                Permission::ROLE_LIST->value,
                Permission::PERMISSION_LIST->value,
                Permission::USER_LIST->value,
                Permission::VIEW_ALL_USERS_ACTIVITIES->value,
                Permission::VIEW_SELF_USERS_ACTIVITIES->value,
            ])
        ) {
            $this->add(name: 'user_mgmt', title: 'Team & Access', icon: 'ti ti-shield-lock', url: null);

            if ($this->user->hasPermissionTo(Permission::ROLE_LIST->value)) {
                $this->addSubmenu(title: 'Roles & IP Rules', url: route('admin.roles.index'));
            }

            if ($this->user->hasPermissionTo(Permission::PERMISSION_LIST->value)) {
                $this->addSubmenu(title: 'Permissions', url: route('admin.permissions.index'));
            }

            if ($this->user->hasPermissionTo(Permission::USER_LIST->value)) {
                $this->addSubmenu(title: 'Team Members', url: route('admin.users.index'));
            }

            if ($this->user->canAny([Permission::VIEW_ALL_USERS_ACTIVITIES, Permission::VIEW_SELF_USERS_ACTIVITIES])) {
                $this->addSubmenu(title: 'Audit Activity', url: route('admin.user-activities.index'));
            }
        }

        // Sales & AI/IT CRM Pipeline
        if (
            $this->user->canAny([
                Permission::CUSTOMER_LIST->value,
                Permission::SCAM_LIST->value,
                Permission::ESCALATION_LIST->value,
                Permission::ESCALATION_LIST_SELF->value,
            ])
        ) {
            $this->add(name: 'scam_mgmt', title: 'CRM Pipeline', icon: 'ti ti-rocket', url: null);

            if ($this->user->hasPermissionTo(Permission::CUSTOMER_LIST->value)) {
                $this->addSubmenu(title: 'Clients & Accounts', url: route('admin.customers.index'));
            }

            if ($this->user->hasPermissionTo(Permission::SCAM_LIST->value)) {
                $this->addSubmenu(title: 'Projects & Deals', url: route('admin.scams.index'));
            }

            if ($this->user->hasPermissionTo(Permission::SCAM_LEAD_LIST->value)) {
                $this->addSubmenu(title: 'Inbound Leads', url: route('admin.scam-leads.index'));
            }

            // if ($this->user->hasPermissionTo(Permission::SCAM_LEAD_LIST->value)) {
            //     $this->addSubmenu(title: 'Partner / BPO Leads', url: route('admin.vltrading.index'));
            // }

            if ($this->user->hasPermissionTo(Permission::CUSTOMER_ENQUIRY_LIST->value)) {
                $isSales = $userRole === 'sales' || \App\Models\CustomerEnquiry::whereSalesAssignee($this->user->id)->exists();
                $isDrafting = $userRole === 'drafting' || \App\Models\CustomerEnquiry::whereDraftingAssignee($this->user->id)->exists();

                if ($userRole === 'admin') {
                    $isSales = true;
                    $isDrafting = true;
                }

                if ($isSales) {
                    $this->addSubmenu(title: 'Client Enquiries', url: route('admin.customer-enquiries.index', ['type' => 'sales']));
                }

                if ($isDrafting) {
                    $this->addSubmenu(title: 'Delivery Escalations', url: route('admin.customer-enquiries.index', ['type' => 'drafting']));
                }
            }
        }

        // Analytics & Reports
        if (
            $this->user->canAny([
                Permission::REPORT_USER_SCAM_STATUS,
                Permission::REPORT_SCAM_STATUS_TRANSITION,
            ])
        ) {
            $this->add(name: 'reports', title: 'Analytics', icon: 'ti ti-chart-dots', url: null);

            if ($this->user->hasPermissionTo(Permission::REPORT_USER_SCAM_STATUS)) {
                $this->addSubmenu(title: 'Project & Deal Report', url: route('admin.reports.user-case-report'));
            }
            if ($this->user->hasPermissionTo(Permission::REPORT_SCAM_STATUS_TRANSITION)) {
                $this->addSubmenu(title: 'Pipeline Transition Report', url: route('admin.reports.scam-status-transition-report'));
            }
        }

        // AI & CRM Master Configuration
        if (
            $this->user->canAny([
                Permission::SCAM_TYPE_LIST->value,
                Permission::SCAM_STATUS_LIST->value,
                Permission::SCAM_SOURCE_LIST->value,
                Permission::CUSTOMER_ENQUIRY_STATUS_LIST->value,
                Permission::SCAM_REGISTRATION_AMOUNT_LIST->value,
                Permission::LAWYER_LIST->value,
                Permission::SPECIALIZATION_LIST->value,
            ])
        ) {
            $this->add(name: 'master', title: 'CRM Setup', icon: 'ti ti-adjustments-horizontal', url: null);

            if ($this->user->can(Permission::SCAM_TYPE_LIST->value)) {
                $this->addSubmenu(title: 'Service Categories', url: route('admin.scam-types.index'));
            }

            if ($this->user->can(Permission::SCAM_STATUS_LIST->value)) {
                $this->addSubmenu(title: 'Pipeline Stages', url: route('admin.scam-statuses.index'));
            }

            if ($this->user->can(Permission::CUSTOMER_ENQUIRY_STATUS_LIST->value)) {
                $this->addSubmenu(title: 'Enquiry Statuses', url: route('admin.customer-enquiry-statuses.index'));
            }

            if ($this->user->can(Permission::SCAM_SOURCE_LIST->value)) {
                $this->addSubmenu(title: 'Lead Channels', url: route('admin.scam-sources.index'));
            }

            if ($this->user->can(Permission::SCAM_REGISTRATION_AMOUNT_LIST->value)) {
                $this->addSubmenu(title: 'Retainer & Deal Tiers', url: route('admin.scam-registration-amounts.index'));
            }
        }

        // Notifications
        if (
            $this->user->canAny([
                Permission::NOTIFICATION_LIST->value,
                Permission::NOTIFICATION_LIST_SELF->value,
            ])
        ) {
            $this->add(name: 'notifications', title: 'Notifications', icon: 'ti ti-bell', url: route('admin.notifications.index'));
        }

        // AI & Automation Hub
        if (
            $this->user->canAny([
                Permission::LOGIN_SETTINGS->value,
                Permission::USER_PREFERENCES->value,
                Permission::WHATSAPP_MESSAGE_LOGS->value,
            ])
        ) {
            $this->add(name: 'ai_hub', title: 'AI & Automation', icon: 'ti ti-sparkles', url: null);

            if ($this->user->can(Permission::LOGIN_SETTINGS->value)) {
                $this->addSubmenu(title: 'AI Lead Inbox', url: route('admin.settings.chatbot.leads'));
                $this->addSubmenu(title: 'AI Chat Sessions', url: route('admin.chat-sessions.index'));
                $this->addSubmenu(title: 'Velantrio AI Config', url: route('admin.settings.chatbot'));
            }

            if ($this->user->can(Permission::WHATSAPP_MESSAGE_LOGS->value)) {
                $this->addSubmenu(title: 'WhatsApp Logs', url: route('admin.whatsapp-message-logs.index'));
            }
        }

        // System Settings
        if (
            $this->user->canAny([
                Permission::LOGIN_SETTINGS->value,
                Permission::USER_PREFERENCES->value,
                Permission::BUSINESS_SETTINGS->value,
            ])
        ) {
            $this->add(name: 'settings', title: 'Settings', icon: 'ti ti-settings', url: null);

            if ($this->user->can(Permission::USER_PREFERENCES->value)) {
                $this->addSubmenu(title: 'Preferences', url: route('admin.preferences.index'));
            }

            if ($this->user->can(Permission::LOGIN_SETTINGS->value)) {
                $this->addSubmenu(title: 'Security & Login', url: route('admin.settings.login'));
            }

            if ($this->user->can(Permission::BUSINESS_SETTINGS->value)) {
                $this->addSubmenu(title: 'SLA & Auto-Assign', url: route('admin.settings.business'));
            }
        }

        // Operations & Team Leads
        if ($this->user->can(Permission::SUB_ADMIN_MANAGEMENT->value)) {
            $this->add(name: 'sub_admin', title: 'Team Leads View', icon: 'ti ti-user-star', url: route('admin.sub_admin'));
        }

        // Content & Portal CMS
        if ($this->user->canAny([Permission::BLOG_LIST->value, Permission::APP_UI_DATA_LIST->value])) {
            $this->add(name: 'cms', title: 'Content & Portal', icon: 'ti ti-world-www', url: null);

            if ($this->user->can(Permission::BLOG_LIST->value)) {
                $this->addSubmenu(title: 'Blog & Insights', url: route('admin.blog.index'));
            }

            if ($this->user->can(Permission::APP_UI_DATA_LIST->value)) {
                $this->addSubmenu(title: 'Portal UI Content', url: route('admin.app-ui-data.index'));
            }
        }

        // Server & DevOps Telemetry
        if (
            $this->user->canAny([
                Permission::PULSE_MONITOR->value,
                Permission::TELESCOPE->value,
                Permission::PHPINFO->value,
                Permission::LARAVEL_INFO->value,
            ])
        ) {
            $this->add(name: 'server', title: 'DevOps & Health', icon: 'ti ti-server-2', url: null);

            if ($this->user->can(Permission::PULSE_MONITOR->value)) {
                $this->addSubmenu(title: 'Pulse Telemetry', url: route('pulse'));
            }

            if ($this->user->can(Permission::PHPINFO->value)) {
                $this->addSubmenu(title: 'PHP Runtime', url: route('admin.server.phpinfo'));
            }

            if ($this->user->can(Permission::LARAVEL_INFO->value)) {
                $this->addSubmenu(title: 'Laravel Info', url: route('admin.server.laravel-info'));
            }
        }
    }
}
