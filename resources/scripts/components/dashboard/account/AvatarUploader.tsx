import React, { useEffect, useRef, useState } from 'react';
import tw from 'twin.macro';
import { useStoreActions, useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import Avatar from '@/components/Avatar';
import { Button } from '@/components/elements/button/index';
import { Dialog } from '@/components/elements/dialog';
import { AVATAR_MAX_BYTES, AVATAR_TYPES, deleteAvatar, uploadAvatar } from '@/api/account/avatar';
import { httpErrorToHuman } from '@/api/http';

// XDPANEL: ganti/hapus foto profil sendiri, dengan pratinjau sebelum disimpan.

export default () => {
    const user = useStoreState((state: ApplicationStore) => state.user.data!);
    const updateUserData = useStoreActions((actions: any) => actions.user.updateUserData);
    const input = useRef<HTMLInputElement>(null);
    const [file, setFile] = useState<File | null>(null);
    const [preview, setPreview] = useState<string | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const [confirmDelete, setConfirmDelete] = useState(false);

    useEffect(() => {
        if (!file) {
            setPreview(null);
            return;
        }
        const url = URL.createObjectURL(file);
        setPreview(url);

        return () => URL.revokeObjectURL(url);
    }, [file]);

    const reset = () => {
        setFile(null);
        if (input.current) input.current.value = '';
    };

    const onPick = (e: React.ChangeEvent<HTMLInputElement>) => {
        const picked = e.target.files?.[0];
        setError(null);
        if (!picked) return;

        if (AVATAR_TYPES.indexOf(picked.type) < 0) {
            setError('Format harus JPG, PNG, atau WebP.');
            reset();
            return;
        }
        if (picked.size > AVATAR_MAX_BYTES) {
            setError('Ukuran gambar maksimal 2 MB.');
            reset();
            return;
        }

        setFile(picked);
    };

    const onSave = () => {
        if (!file) return;
        setBusy(true);
        setError(null);
        uploadAvatar(file)
            .then((avatarUrl) => {
                updateUserData({ avatarUrl });
                reset();
            })
            .catch((e) => setError(httpErrorToHuman(e)))
            .then(() => setBusy(false));
    };

    const onDelete = () => {
        setBusy(true);
        setError(null);
        deleteAvatar()
            .then(() => {
                updateUserData({ avatarUrl: null });
                setConfirmDelete(false);
            })
            .catch((e) => setError(httpErrorToHuman(e)))
            .then(() => setBusy(false));
    };

    return (
        <div css={tw`flex flex-col items-start gap-3`}>
            <Dialog.Confirm
                open={confirmDelete}
                onClose={() => setConfirmDelete(false)}
                title={'Hapus foto profil?'}
                confirm={'Hapus'}
                onConfirmed={onDelete}
            >
                Foto profil kamu akan dihapus dan diganti tampilan tanpa foto.
            </Dialog.Confirm>

            <div css={tw`relative`}>
                {preview ? (
                    <span
                        css={tw`inline-flex w-20 h-20 rounded-full overflow-hidden`}
                        style={{ boxShadow: '0 0 0 2px var(--xd-accent-500, #8b5cf6)' }}
                    >
                        <img src={preview} alt={'Pratinjau'} css={tw`w-full h-full object-cover`} />
                    </span>
                ) : (
                    <Avatar.User className={'w-20 h-20'} />
                )}
            </div>

            <input
                ref={input}
                type={'file'}
                accept={AVATAR_TYPES.join(',')}
                css={tw`hidden`}
                onChange={onPick}
                data-testid={'avatar-input'}
            />

            {file ? (
                <div css={tw`flex flex-wrap gap-2`}>
                    <Button size={Button.Sizes.Small} onClick={onSave} disabled={busy}>
                        {busy ? 'Menyimpan…' : 'Simpan foto'}
                    </Button>
                    <Button.Text size={Button.Sizes.Small} onClick={reset} disabled={busy}>
                        Batal
                    </Button.Text>
                </div>
            ) : (
                <div css={tw`flex flex-wrap gap-2`}>
                    <Button.Text size={Button.Sizes.Small} onClick={() => input.current?.click()} disabled={busy}>
                        {user.avatarUrl ? 'Ganti foto' : 'Upload foto'}
                    </Button.Text>
                    {user.avatarUrl && (
                        <Button.Danger
                            size={Button.Sizes.Small}
                            variant={Button.Variants.Secondary}
                            onClick={() => setConfirmDelete(true)}
                            disabled={busy}
                        >
                            Hapus
                        </Button.Danger>
                    )}
                </div>
            )}
            <p css={tw`text-xs text-neutral-500`}>JPG, PNG, atau WebP · maks. 2 MB · dipotong persegi.</p>
            {error && (
                <p role={'alert'} css={tw`text-xs text-red-300`}>
                    {error}
                </p>
            )}
        </div>
    );
};
