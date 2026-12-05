import { request } from '../api';

/**
 * القيمة الفارغة في كل حقل تعني «كما في ملف ‎.env على الخادم»، فلا يُحفظ
 * إلا ما غيّره المسؤول فعلاً.
 */
const SWITCHES = [
    { key: 'visitor_chat', label: 'محادثة الزوار', hint: 'فقاعة المساعد في زاوية صفحات الموقع العامة.' },
    { key: 'drafts', label: 'مسودات لوحة التحكم', hint: 'أزرار «اكتب مسودة» في المقالات والأسئلة الشائعة والظهور في البحث.' },
    { key: 'triage', label: 'تصنيف الطلبات الواردة', hint: 'سطر يلخّص كل طلب في شاشة الزوار. لا يُرسَل الاسم ولا الرقم ولا البريد.' },
];

export default function aiSettingsPage() {
    return {
        loading: true,
        saving: false,
        testing: false,
        error: '',
        saved: false,
        formErrors: {},
        testResult: null,

        switches: SWITCHES,
        providers: [],
        effective: {},
        env: {},
        form: { provider: '', model: '', visitor_chat_enabled: null, drafts_enabled: null, triage_enabled: null },

        async init() {
            try {
                this.apply(await request('GET', '/api/ai/settings'));
            } catch (e) {
                this.error = e.message;
            }
            this.loading = false;
        },

        apply(payload) {
            const data = payload?.data ?? {};

            this.providers = data.providers ?? [];
            this.effective = data.effective ?? {};
            this.env = data.env ?? {};
            this.form = {
                provider: data.provider ?? '',
                model: data.model ?? '',
                visitor_chat_enabled: data.visitor_chat_enabled ?? null,
                drafts_enabled: data.drafts_enabled ?? null,
                triage_enabled: data.triage_enabled ?? null,
            };
        },

        /** المزوّد الذي سيُستخدم بعد الحفظ: المختار، أو ما في ‎.env. */
        chosenProvider() {
            const name = this.form.provider || this.env.provider;

            return this.providers.find((provider) => provider.name === name) ?? null;
        },

        chooseProvider(name) {
            // اسم موديل من مزوّد آخر لن يعمل عند هذا المزوّد.
            if (name !== this.form.provider) {
                this.form.model = '';
            }
            this.form.provider = name;
        },

        switchValue(key) {
            const value = this.form[`${key}_enabled`];

            return value === null ? '' : (value ? 'on' : 'off');
        },

        setSwitch(key, value) {
            this.form[`${key}_enabled`] = value === '' ? null : value === 'on';
        },

        async save() {
            this.saving = true;
            this.error = '';
            this.saved = false;
            this.formErrors = {};
            this.testResult = null;

            try {
                this.apply(await request('PUT', '/api/ai/settings', {
                    provider: this.form.provider || null,
                    model: this.form.model.trim() || null,
                    visitor_chat_enabled: this.form.visitor_chat_enabled,
                    drafts_enabled: this.form.drafts_enabled,
                    triage_enabled: this.form.triage_enabled,
                }));
                this.saved = true;
            } catch (e) {
                this.error = e.message;
                this.formErrors = e.errors ?? {};
            }

            this.saving = false;
        },

        async test() {
            this.testing = true;
            this.testResult = null;

            try {
                const payload = await request('POST', '/api/ai/settings/test');
                this.testResult = { ok: true, ...payload.data };
            } catch (e) {
                this.testResult = { ok: false, message: e.message };
            }

            this.testing = false;
        },
    };
}
