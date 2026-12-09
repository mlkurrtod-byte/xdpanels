import http from '@/api/http';

// XDPANEL: foto profil milik user yang login.

export const AVATAR_MAX_BYTES = 2 * 1024 * 1024;
export const AVATAR_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

export const uploadAvatar = async (file: File): Promise<string> => {
    const form = new FormData();
    form.append('avatar', file);

    const { data } = await http.post('/api/client/xd/avatar', form, {
        headers: { 'Content-Type': 'multipart/form-data' },
    });

    return data.avatar_url;
};

export const deleteAvatar = async (): Promise<void> => {
    await http.delete('/api/client/xd/avatar');
};
