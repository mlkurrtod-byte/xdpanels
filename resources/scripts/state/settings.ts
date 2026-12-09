import { action, Action } from 'easy-peasy';

export interface SiteSettings {
    name: string;
    locale: string;
    brand: {
        name: string;
        tagline: string;
        logo: string;
        logoMark: string;
        defaultAvatar?: string | null;
    };
}

export interface SettingsStore {
    data?: SiteSettings;
    setSettings: Action<SettingsStore, SiteSettings>;
}

const settings: SettingsStore = {
    data: undefined,

    setSettings: action((state, payload) => {
        state.data = payload;
    }),
};

export default settings;
