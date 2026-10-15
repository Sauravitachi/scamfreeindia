<?php

namespace App\Services;

use App\Constants\Setting as SettingConstant;
use App\Http\Requests\Admin\BusinessSettingsRequest;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class SettingService extends Service
{
    public function set(string|SettingConstant $key, $value, string $tag): void
    {
        $key = is_string($key) ? $key : $key->value;
        Setting::updateOrCreate(['key' => $key, 'tag' => $tag], ['value' => $value]);
    }

    public function get(string|SettingConstant $key, $default = null)
    {
        $key = is_string($key) ? $key : $key->value;
        $settings = Setting::where('key', $key)->first(['value']);

        return $settings ? $settings->value : $default;
    }

    public function getMultiple(array $keys): Collection
    {
        $keys = array_map(fn ($key) => is_string($key) ? $key : $key->value, $keys);

        return Setting::whereIn('key', $keys)->get(['id', 'key', 'value'])->keyBy('key');
    }

    public function updateLoginSetting(Request $request): bool
    {
        if ($request->has('panel_login')) {
            $status = (bool) $request->input('panel_login', true);
            $this->set(SettingConstant::PANEL_LOGIN, $status, 'login');
            ActivityLogService::getInstance()->changedSetting(($status ? 'Enabled' : 'Disabled') . ' Panel Login');
        }

        if ($request->has('ip_login')) {
            $status = (bool) $request->input('ip_login', true);
            $this->set(SettingConstant::IP_LOGIN, $status, 'login');
            ActivityLogService::getInstance()->changedSetting(($status ? 'Enabled' : 'Disabled') . ' IP Based Login');
        }

        if ($request->has('allowed_ips')) {
            $ips = $request->input('allowed_ips');
            $this->set(SettingConstant::ALLOWED_IPS, $ips, 'login');
            ActivityLogService::getInstance()->changedSetting('Updated Allowed IPs for Login');
        }

        return true;
    }

    public function updateBusinessSetting(BusinessSettingsRequest $request): void
    {
        $keys = Setting::where('tag', 'business')->pluck('key')->toArray();
        $keys = array_unique(array_merge($keys, array_keys($request->validated())));

        foreach ($keys as $key) {
            $newValue = $request->validated($key);
            if (is_array($newValue)) {
                $newValue = json_encode($newValue);
            }
            $this->set($key, $newValue, 'business');
        }
    }

    public function updateChatbotSetting(\App\Http\Requests\Admin\ChatbotSettingsRequest $request): void
    {
        $keys = [
            'chatbot_enabled',
            'chatbot_gemini_api_key',
            'chatbot_model',
            'chatbot_temperature',
            'chatbot_system_prompt',
            'chatbot_default_action_link',
            'chatbot_default_action_label_en',
            'chatbot_default_action_label_hi',
        ];

        // chatbot_enabled switch handling (checkbox is only sent when checked)
        $enabled = $request->boolean('chatbot_enabled') ? '1' : '0';
        $this->set('chatbot_enabled', $enabled, 'chatbot');

        foreach ($keys as $key) {
            if ($key === 'chatbot_enabled') {
                continue;
            }
            $value = $request->input($key);
            $this->set($key, $value, 'chatbot');
        }

        ActivityLogService::getInstance()->changedSetting('Updated Chatbot Settings');
    }
}
