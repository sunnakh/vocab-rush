export type QuizMode = 'strict' | 'casual';

export type QuizCard = {
    ulid: string;
    title: string;
    mode: QuizMode;
    question_count: number;
    seconds_per_question: number;
    upvotes_count: number;
    runs_count: number;
    creator: { name: string; avatar_url: string | null };
};

export type RecentPlay = {
    ulid: string;
    title: string;
    passed: boolean;
    available: boolean;
};

export type Paginated<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
};
