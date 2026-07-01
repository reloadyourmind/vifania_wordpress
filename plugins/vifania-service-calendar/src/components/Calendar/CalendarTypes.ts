export type EventDefinition = {
    name: string;
    time: string;
    backgroundColor?: string;
	link: string;
};

export type DayDefinition = {
    name: string;
    number: string;
    events?: EventDefinition[];
};
