<?php

use Diglactic\Breadcrumbs\Breadcrumbs;
use Diglactic\Breadcrumbs\Generator as BreadcrumbTrail;

if (! class_exists('Bc')) {
    /**
     * @method static void resource(string $name, string $pluralTitle, ?string $singularTitle = null)
     */
    class Bc extends Breadcrumbs
    {
        // IDE support for custom macro 'resource'
    }
}

Bc::macro('resource', function (string $name, string $pluralTitle, ?string $singularTitle = null) {
    Bc::for("admin.$name.index", function ($trail) use ($name, $pluralTitle) {
        $trail->parent('admin.dashboard');
        $trail->push($pluralTitle, route("admin.$name.index"));
    });

    Bc::for("admin.$name.create", function ($trail) use ($name, $pluralTitle, $singularTitle) {
        $trail->parent("admin.$name.index");
        $trail->push('Add New '.($singularTitle ?? $pluralTitle), route("admin.$name.create"));
    });

    Bc::for("admin.$name.edit", function ($trail) use ($name, $pluralTitle, $singularTitle) {
        $trail->parent("admin.$name.index");
        $trail->push('Edit '.($singularTitle ?? $pluralTitle));
    });

    Bc::for("admin.$name.show", function ($trail) use ($name) {
        $trail->parent("admin.$name.index");
        $trail->push('Details');
    });
});

Bc::for('admin.dashboard', function (BreadcrumbTrail $trail) {
    $trail->push('Command Center', route('admin.home'));
});

Bc::for('admin.profile.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.dashboard');
    $trail->push('Profile');
});

Bc::for('admin.account-settings.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.dashboard');
    $trail->push('Account Settings');
});

Bc::resource(name: 'roles', pluralTitle: 'Roles & IP Rules', singularTitle: 'Role');
Bc::resource(name: 'permissions', pluralTitle: 'Permissions', singularTitle: 'Permission');
Bc::resource(name: 'users', pluralTitle: 'Team Members', singularTitle: 'Team Member');
Bc::resource(name: 'scam-types', pluralTitle: 'Service Categories', singularTitle: 'Service Category');
Bc::resource(name: 'scam-statuses', pluralTitle: 'Pipeline Stages', singularTitle: 'Pipeline Stage');
Bc::resource(name: 'customer-enquiry-statuses', pluralTitle: 'Enquiry Statuses', singularTitle: 'Enquiry Status');
Bc::resource(name: 'scam-sources', pluralTitle: 'Lead Channels', singularTitle: 'Lead Channel');
Bc::resource(name: 'scam-registration-amounts', pluralTitle: 'Retainer & Deal Tiers', singularTitle: 'Retainer Tier');
Bc::resource(name: 'customers', pluralTitle: 'Clients & Accounts', singularTitle: 'Client');
Bc::resource(name: 'scams', pluralTitle: 'Projects & Deals', singularTitle: 'Project / Deal');
Bc::resource(name: 'customer-enquiries', pluralTitle: 'Client Enquiries', singularTitle: 'Client Enquiry');
Bc::resource(name: 'scam-leads', pluralTitle: 'Inbound Leads', singularTitle: 'Inbound Lead');
Bc::resource(name: 'lawyer', pluralTitle: 'Consultant Leads', singularTitle: 'Consultant Lead');
Bc::resource(name: 'vltrading', pluralTitle: 'Partner / BPO Leads', singularTitle: 'Partner Lead');
Bc::resource(name: 'escalations', pluralTitle: 'Delivery Escalations', singularTitle: 'Escalation');
Bc::resource(name: 'notifications', pluralTitle: 'Notifications', singularTitle: 'Notification');
Bc::resource(name: 'user-activities', pluralTitle: 'Audit Activity', singularTitle: 'Activity Log');
Bc::resource(name: 'blog', pluralTitle: 'Blog & Insights', singularTitle: 'Article');
Bc::resource(name: 'app-ui-data', pluralTitle: 'Portal UI Content', singularTitle: 'UI Block');
Bc::resource(name: 'states', pluralTitle: 'Regions & States', singularTitle: 'Region');
Bc::resource(name: 'lawyers', pluralTitle: 'Consultants', singularTitle: 'Consultant');
Bc::resource(name: 'specializations', pluralTitle: 'Tech Stacks', singularTitle: 'Tech Stack');
Bc::resource('whatsapp-message-logs', pluralTitle: 'WhatsApp Logs', singularTitle: 'WhatsApp Log');

Bc::for('admin.reports.user-case-report', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.dashboard');
    $trail->push('Project & Deal Report');
});

Bc::for('admin.reports.scam-status-transition-report', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.dashboard');
    $trail->push('Pipeline Transition Report');
});

Bc::for('admin.preferences.index', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.dashboard');
    $trail->push('Preferences');
});

Bc::for('admin.settings.login', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.dashboard');
    $trail->push('Security & Login Settings');
});

Bc::for('admin.settings.business', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.dashboard');
    $trail->push('SLA & Auto-Assign Settings');
});

BC::for('admin.scam-statuses.transition', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.scam-statuses.index');
    $trail->push('Stage Transitions');
});

BC::for('admin.server.laravel-info', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.dashboard');
    $trail->push('DevOps & Health')->push('Laravel Info');
});

BC::for('admin.sub_admin', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.dashboard');
    $trail->push('Team Leads View', route('admin.sub_admin'));
});

Bc::for('admin.chat-sessions.index', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.dashboard');
    $trail->push('AI Chat Sessions', route('admin.chat-sessions.index'));
});

Bc::for('admin.settings.chatbot', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.dashboard');
    $trail->push('Velantrio AI Config', route('admin.settings.chatbot'));
});

Bc::for('admin.settings.chatbot.leads', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.settings.chatbot');
    $trail->push('AI Lead Inbox', route('admin.settings.chatbot.leads'));
});
