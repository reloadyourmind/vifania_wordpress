import { Row } from 'antd';
import { DayDefinition, EventDefinition } from './CalendarTypes';
import { DayOfWeek } from './DayOfWeek';
import * as React from 'react';
import styled from 'styled-components';
import axios from 'axios';
import moment from 'moment';
import 'moment/locale/ru';

moment.locale( 'ru' );

const DAY_NAMES = [
	'Понедельник',
	'Вторник',
	'Среда',
	'Четверг',
	'Пятница',
	'Суббота',
	'Воскресенье',
];

type CalendarEvent = {
	id: string;
	name: string;
	event_date: string;
	event_time: string;
	background_color?: string;
	link?: string;
};

const getWeekdayIndex = (dateString: string): number => {
	const day = new Date(`${dateString}T12:00:00`).getDay();
	return day === 0 ? 6 : day - 1;
};

const dedupeByWeekdayAndTitle = (events: CalendarEvent[]): CalendarEvent[] => {
	const seen = new Map<string, CalendarEvent>();

	events.forEach((event) => {
		if (!event.event_date) {
			return;
		}

		const weekday = getWeekdayIndex(event.event_date);
		const key = `${weekday}:${event.name}`;

		if (!seen.has(key)) {
			seen.set(key, event);
		}
	});

	return Array.from(seen.values());
};

const transformEventsToDays = (events: CalendarEvent[]): DayDefinition[] => {
	const deduped = dedupeByWeekdayAndTitle(events);
	const startOfWeek = moment().startOf('isoWeek');

	return DAY_NAMES.map((dayName, index) => {
		const dayMoment = startOfWeek.clone().add(index, 'days');
		const dayEvents = deduped.filter(
			(event) =>
				event.event_date && getWeekdayIndex(event.event_date) === index
		);

		return {
			name: dayName,
			number: dayMoment.format('D'),
			events: dayEvents.map( (event): EventDefinition => ({
				name: event.name,
				link: event.link || '',
				time: event.event_time || '',
				backgroundColor: event.background_color || '#E2E9EE',
			} ) ),
		};
	});
};

export const Calendar = () => {
	const [days, setDays] = React.useState<DayDefinition[]>([]);

	React.useEffect(() => {
		const fetchEvents = async () => {
			try {
				const response = await axios.get<CalendarEvent[]>(
					'/wp-json/vifania/v1/service-calendar/events'
				);

				setDays(transformEventsToDays(response.data));
			} catch (error) {
				console.error('Error fetching calendar events:', error);
			}
		};

		fetchEvents();
	}, []);

	return (
		<StyledWrapper>
			<Row wrap={false}>
				{days.map((day) => (
					<DayOfWeek key={day.name} {...day} />
				))}
			</Row>
		</StyledWrapper>
	);
};

const StyledWrapper = styled.div`
	background-color: #ffffff;
	border-radius: 25px;
	overflow: hidden;
`;
