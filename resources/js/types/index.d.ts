export interface User {
    id: number;
    name: string;
    username: string;
    email: string;
    no_hp?: string | null;
    avatar?: string | null;
    roles: string[];
    jurusan_id?: number | null;
    email_verified_at?: string;
}

export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    auth: {
        user: User;
    };
    flash?: {
        success?: string | null;
    };
    errors?: Record<string, string>;
};
