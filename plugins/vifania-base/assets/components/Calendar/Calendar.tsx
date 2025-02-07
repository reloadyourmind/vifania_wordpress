import {Row, Typography} from 'antd';
import {DayDefinition} from './CalendarTypes';
import {DayOfWeek} from './DayOfWeek';
import {Moment} from 'moment';
import * as React from 'react';
import {useTranslation} from 'react-i18next';
import styled from 'styled-components';
import axios from 'axios'; // For API requests

export const Calendar = () => {
	const { t } = useTranslation();
	const [days, setDays] = React.useState<DayDefinition[]>([]);
	const [startWeek, setStartWeek] = React.useState<Moment | null>(null);

	React.useEffect(() => {
		// Fetch events data from the REST API
		const fetchEvents = async () => {
			try {
				const response = await axios.get('/wp-json/wp/v2/events'); // Adjust endpoint as needed
				const events = response.data;

				// Transform events into DayDefinition format
				const transformedDays: {
					number: string;
					name: string;
					events: { backgroundColor: any; name: any; time: any }[]
				}[] = transformEventsToDays(events);

				setDays(transformedDays);
			} catch (error) {
				console.error('Error fetching events:', error);
			}
		};

		fetchEvents();
	}, []);

	const transformEventsToDays = (events: any[]): {
		number: string;
		name: string;
		events: { backgroundColor: any; name: any; time: any }[]
	}[] => {
		const daysOfWeek = [
			'Понедельник',
			'Вторник',
			'Среда',
			'Четверг',
			'Пятница',
			'Суббота',
			'Воскресенье',
		];

		// Group events by day of the week
		return daysOfWeek.map((dayName, index) => {
			const dayEvents = events.filter(
				(event) => new Date(event.meta.event_date).getDay() === (index + 1) % 7 // Adjust day indexing
			);
			console.log(dayEvents);
			return {
				name: dayName,
				number: '', // Can be computed based on startWeek if needed
				events: dayEvents.map((event) => ({
					name: event.title.rendered,
					link: event.link,
					time: event.meta.event_time,
					backgroundColor: event.meta.background_color || '#D9D9D9', // Default color
				})),
			};
		});
	};

	const getWeekInterval = (startOfWeek?: Moment, endOfWeek?: Moment) => {
		const interval = [
			startOfWeek?.format('D'),
			t(`Calendar.Month.${startOfWeek?.format('MMMM')}`),
			'—',
			endOfWeek?.format('D'),
			t(`Calendar.Month.${endOfWeek?.format('MMMM')}`),
			endOfWeek?.format('YYYY'),
			t(`Calendar.Year.Short`),
		];

		return interval.join(' ');
	};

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

const StyledHeader = styled.div`
	display: flex;
	align-items: center;
	height: 75px;
	padding: 0 40px;
	border-bottom: solid 1px #d9d9d9;
`;

const StyledTitle = styled(Typography.Title)`
	font-weight: 500;
	font-size: 20px !important;
	line-height: 24px;
	color: #000000;
	margin: 0 !important;
`;
