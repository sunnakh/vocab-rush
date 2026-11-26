export type QuizMode = 'strict' | 'casual';

/** `official` marks the seeded demo quizzes, shown as Vocab Rush. */
export type QuizCreator = {
    name: string;
    avatar_url: string | null;
    official: boolean;
};

export type QuizCard = {
    ulid: string;
    title: string;
    mode: QuizMode;
    question_count: number;
    seconds_per_question: number;
    upvotes_count: number;
    runs_count: number;
    creator: QuizCreator;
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
