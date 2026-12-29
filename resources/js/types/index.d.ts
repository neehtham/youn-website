export interface User {
    id: number;
    name: string;
    email: string;
    email_verified_at?: string;
}

export interface Website {
    name: string;
    logo_url: string | null;
    email: string;
    phone: string | null;
    address: string | null;
    social_handle: string | null;
    socials: { platform: string; icon: string; url: string }[];
    links: { label: string; url: string }[];
}

export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    website: Website;
    auth: {
        user: User;
    };
};
