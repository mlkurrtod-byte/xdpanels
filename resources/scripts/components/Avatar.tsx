import React, { useEffect, useState } from 'react';
import { useStoreState } from '@/state/hooks';

// XDPANEL: foto profil per user. Tanpa foto -> placeholder "NO PROFILE" netral
// (bukan avatar acak, bukan inisial, bukan layanan eksternal).
// Gambar placeholder resmi bisa dipasang lewat XD_DEFAULT_AVATAR (config/xdpanel.php).

interface Props {
    /** URL foto yang di-upload user; null/undefined = belum punya foto. */
    url?: string | null;
    /** Teks alternatif (mis. username). */
    alt?: string;
    className?: string;
}

const NoProfile = () => {
    const custom = useStoreState((state) => state.settings.data?.brand?.defaultAvatar);

    if (custom) {
        return <img src={custom} alt={'No profile'} className={'w-full h-full object-cover'} draggable={false} />;
    }

    return (
        <svg
            viewBox={'0 0 40 40'}
            className={'w-full h-full'}
            role={'img'}
            aria-label={'No profile'}
            xmlns={'http://www.w3.org/2000/svg'}
        >
            <rect width={'40'} height={'40'} fill={'#1d1d2a'} />
            <circle cx={'20'} cy={'15.5'} r={'6.5'} fill={'#6b6b80'} />
            <path d={'M7 36c1.6-7 6.6-10.5 13-10.5S31.4 29 33 36z'} fill={'#6b6b80'} />
        </svg>
    );
};

const _Avatar = ({ url, alt, className }: Props) => {
    const [failed, setFailed] = useState(false);

    useEffect(() => setFailed(false), [url]);

    return (
        <span
            className={`relative inline-flex flex-shrink-0 overflow-hidden rounded-full ${className || 'w-10 h-10'}`}
            style={{ boxShadow: 'inset 0 0 0 1px rgba(255, 255, 255, 0.08)' }}
        >
            {url && !failed ? (
                <img
                    src={url}
                    alt={alt || ''}
                    className={'w-full h-full object-cover'}
                    draggable={false}
                    onError={() => setFailed(true)}
                />
            ) : (
                <NoProfile />
            )}
        </span>
    );
};

/** Avatar user yang sedang login. */
const _UserAvatar = ({ className }: { className?: string }) => {
    const user = useStoreState((state) => state.user.data);

    return <_Avatar url={user?.avatarUrl} alt={user?.username} className={className} />;
};

_Avatar.displayName = 'Avatar';
_UserAvatar.displayName = 'Avatar.User';

const Avatar = Object.assign(_Avatar, {
    User: _UserAvatar,
});

export default Avatar;
