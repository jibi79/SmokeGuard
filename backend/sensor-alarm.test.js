const test = require('node:test');
const assert = require('node:assert/strict');
const { DEFAULT_ALARM_THRESHOLD, isAlarmActive } = require('./sensor-alarm');

test('uses the default alarm threshold when the device omits one', () => {
  assert.equal(isAlarmActive(DEFAULT_ALARM_THRESHOLD - 1), false);
  assert.equal(isAlarmActive(DEFAULT_ALARM_THRESHOLD), true);
});

test('uses the threshold reported by the device', () => {
  assert.equal(isAlarmActive(200, 300), false);
  assert.equal(isAlarmActive(299, 300), false);
  assert.equal(isAlarmActive(300, 300), true);
});
