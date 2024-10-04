import { action, computed, observable } from 'mobx';
import moment, { Moment } from 'moment';
import axios from 'axios';

export class CalendarStoreClass {
    @observable today?: Moment;
    @observable startOfWeek?: Moment;
    @observable endOfWeek?: Moment;

    @action init() {
        this.today = moment();
        this.startOfWeek = moment().startOf('isoWeek');
        this.endOfWeek = moment().endOf('isoWeek');
    }

    @action isToday(todayNumber: string) {
        return todayNumber === this.today?.format('D');
    }

    @action isSunday(todayNumber: string) {
        return todayNumber === this.endOfWeek?.format('D');
    }

    @computed get startWeek() {
        return moment(this.startOfWeek);
    }

	getEventsFromCalendar() {
		let accessToken = "###"; // Please set your access token.
		let calendarId = "87dab3a08fc6b00b855a3a0fa3800c24ada6be36a911707889faf9f20a2aacef@group.calendar.google.com"; // Please set your calendar ID.

		axios.get(
			`https://www.googleapis.com/calendar/v3/calendars/${calendarId}/events`,
			{
				headers: {
					authorization: `Bearer ${accessToken}`, "Content-Type": "application/json"
				}
			}
		).then((response) => {
			console.log("in axios ", response.data)
		}).catch((err) => {
				console.log("in axios ", err)
			})
		;
	}
}

export const CalendarStore = new CalendarStoreClass();
