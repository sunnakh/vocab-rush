/** Only public fields are shared; the email never reaches the browser. */
export type User = {
    id: number;
    name: string;
    avatar_url: string | null;
};

export type Auth = {
    user: User | null;
};
