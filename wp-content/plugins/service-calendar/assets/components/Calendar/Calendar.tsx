import { Row, Typography } from 'antd';
import { DayDefinition } from './CalendarTypes';
import { DayOfWeek } from './DayOfWeek';
import { CalendarStore } from '../../stores/CalendarStore/CalendarStore';
import { Moment } from 'moment';
import * as React from 'react';
import { useTranslation } from 'react-i18next';
import styled from 'styled-components';

const store = CalendarStore;

export const Calendar = () => {
    const { t } = useTranslation();
    const days: DayDefinition[] = [
        {
            name: 'Понедельник',
            number: store.startWeek.format('D'),
            events: [
                {
                    name: 'Молитвенное служение',
                    time: '19:00',
                    backgroundColor: '#5856D619',
                },
            ],
        },
        {
            name: 'Вторник',
            number: store.startWeek.add(1, 'd').format('D'),
            events: [
                {
                    name: 'Служение для зависимых',
                    time: '19:00',
                    backgroundColor: '#FF950019',
                },
                {
                    name: 'Молодежное домашнее общение',
                    time: '19:00',
                    backgroundColor: '#8E8E9319',
                },
            ],
        },
        {
            name: 'Среда',
            number: store.startWeek.add(2, 'd').format('D'),
            events: [
                {
                    name: 'Общее богослужение',
                    time: '19:00',
                    backgroundColor: '#008DD219',
                },
            ],
        },
        {
            name: 'Четверг',
            number: store.startWeek.add(3, 'd').format('D'),
            events: [
                {
                    name: 'Молодежное домашнее общение',
                    time: '19:00',
                    backgroundColor: '#8E8E9319',
                },
            ],
        },
        {
            name: 'Пятница',
            number: store.startWeek.add(4, 'd').format('D'),
            events: [
                {
                    name: 'Молитвенное служение',
                    time: '19:00',
                    backgroundColor: '#5856D619',
                },
            ],
        },
        {
            name: 'Cуббота',
            number: store.startWeek.add(5, 'd').format('D'),
            events: [
                {
                    name: 'Подростковое служение',
                    time: '15:00',
                    backgroundColor: '#FFCC0019',
                },
            ],
        },
        {
            name: 'Воскресенье',
            number: store.startWeek.add(6, 'd').format('D'),
            events: [
                {
                    name: 'Общее богослужение',
                    time: '10:00',
                    backgroundColor: '#008DD219',
                },
                {
                    name: 'Английский клуб (в церковном кафе)',
                    time: '13:00',
                    backgroundColor: '#FF3B3019',
                },
                {
                    name: 'Молодежное служение',
                    time: '17:00',
                    backgroundColor: '#34C75919',
                },
            ],
        },
    ];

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
                {days.map((day) => {
                    return <DayOfWeek key={day.number} {...day} />;
                })}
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
