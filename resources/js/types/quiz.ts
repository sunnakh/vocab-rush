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
    best_reached: number;
    question_count: number;
    available: boolean;
};

/** The signed-in landing panel on Explore. */
export type PlayerHome = {
    next: {
        ulid: string;
        title: string;
        question_count: number;
        best_reached: number;
        attempts: number;
    } | null;
    record: { played: number; passed: number; runs: number };
    creator: { published: number; plays: number } | null;
};

export type Paginated<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
};
